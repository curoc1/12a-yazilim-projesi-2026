'use strict';

const { app, BrowserWindow, Menu, WebContentsView, dialog, ipcMain, powerMonitor, session, shell } = require('electron');
const fs = require('node:fs/promises');
const path = require('node:path');
const { pathToFileURL } = require('node:url');
const { ConfigStore, DEFAULT_SERVER, normalizeServer, validPin, AUTO_LOCK_MINUTES } = require('./src/config-store');

const TITLE = 'STS Masaüstü Yönetici İstemcisi';
const APP_ID = 'com.stajtakipsistemi.desktop.admin';
const PARTITION = 'persist:sts-admin';
const SHELL_FILE = path.join(__dirname, 'renderer', 'shell.html');
const SHELL_URL = pathToFileURL(SHELL_FILE).href;
const OFFLINE_URL = pathToFileURL(path.join(__dirname, 'renderer', 'offline.html')).href;
const ROUTES = ['/schools', '/reports', '/admin/audit'];
const SECURITY = {
  contextIsolation: true,
  nodeIntegration: false,
  sandbox: true,
  webSecurity: true,
  allowRunningInsecureContent: false,
  devTools: false
};
const DOWNLOADS = new Set();

let win;
let config;
let adminSession;
let view;
let attached = false;
let headerHeight = 0;
let lockMode = '';
let settingsOpen = false;
let overlayCovered = false;
let clearing = false;
let outputBusy = false;
let offline = null;
let pendingUrl = '';
let currentPath = '';
let navigationId = 0;
let accessId = 0;
let health = null;
let healthRequest;
let healthTimer;
let idleTimer;
let lastUnlockAt = 0;

function state() {
  return {
    host: new URL(config.server).host,
    server: config.server,
    defaultServer: DEFAULT_SERVER,
    hasPin: config.hasPin,
    autoLock: config.autoLock,
    retryAt: config.retryAt,
    lockMode,
    settingsOpen,
    offline,
    health,
    currentPath,
    canBack: Boolean(view?.webContents.navigationHistory.canGoBack()),
    canForward: Boolean(view?.webContents.navigationHistory.canGoForward()),
    maximized: win.isMaximized()
  };
}

function publish() {
  if (win && !win.isDestroyed()) win.webContents.send('shell:state', state());
}

function toast(message, type = 'success') {
  if (win && !win.isDestroyed()) win.webContents.send('shell:toast', { message, type });
}

function viewAllowed() {
  return Boolean(win && !win.isDestroyed() && !lockMode && !settingsOpen && !overlayCovered && !clearing
    && !offline && view && headerHeight > 0);
}

function syncView() {
  if (!win || win.isDestroyed() || !view) return;
  if (!viewAllowed()) {
    if (attached) {
      view.setVisible(false);
      win.contentView.removeChildView(view);
      attached = false;
      win.webContents.focus();
    }
    return;
  }

  const [width, height] = win.getContentSize();
  view.setBounds({ x: 0, y: headerHeight, width, height: Math.max(0, height - headerHeight) });
  if (!attached) {
    win.contentView.addChildView(view);
    view.setVisible(true);
    attached = true;
  }
}

function destroyView() {
  if (!view) return;
  if (attached && win && !win.isDestroyed()) win.contentView.removeChildView(view);
  const contents = view.webContents;
  view = undefined;
  attached = false;
  navigationId += 1;
  if (!contents.isDestroyed()) {
    const closed = new Promise(resolve => contents.once('destroyed', resolve));
    contents.close({ waitForBeforeUnload: false });
    return closed;
  }
}

function updateDisplay() {
  syncView();
  publish();
}

function parseLink(value) {
  try {
    const url = new URL(value);
    if (!url.username && !url.password) return url;
  } catch {
    return null;
  }
  return null;
}

function sameOrigin(value) {
  const url = parseLink(value);
  return Boolean(url && ['https:', 'http:'].includes(url.protocol) && url.origin === config.server);
}

function openExternal(value) {
  const url = parseLink(value);
  if (url?.protocol === 'https:' && viewAllowed()) {
    shell.openExternal(url.href).catch(() => toast('Bağlantı tarayıcıda açılamadı.', 'error'));
  }
}

function showOffline(message) {
  currentPath = '';
  offline = { message };
  updateDisplay();
}

function failNavigation(code) {
  const messages = {
    [-7]: 'Sunucu yanıt vermeden bağlantı süresi doldu.',
    [-21]: 'Ağ bağlantısı değişti.',
    [-105]: 'Sunucu adresi çözümlenemedi.',
    [-106]: 'Ağ bağlantısı kesildi.',
    [-102]: 'Sunucu bağlantıyı kabul etmedi.',
    [-200]: 'Sunucu sertifikasının adı adresle eşleşmiyor.',
    [-201]: 'Sunucu sertifikasının geçerlilik süresi dolmuş veya henüz başlamamış.',
    [-202]: 'Sunucu sertifikası güvenilir bir makam tarafından doğrulanamadı.'
  };
  showOffline(messages[code] || 'Sayfa yüklenemedi. Ağ bağlantısını ve sunucu adresini kontrol edin.');
}

function shortcut(event, input) {
  if (input.type === 'keyDown' && input.control && input.shift && !input.alt
    && !input.meta && input.key.toLowerCase() === 'l') {
    event.preventDefault();
    if (!input.isAutoRepeat) requestLock();
  }
}

function createView() {
  const remote = new WebContentsView({ webPreferences: { ...SECURITY, partition: PARTITION } });
  view = remote;
  remote.setVisible(false);
  const contents = remote.webContents;

  contents.on('before-input-event', shortcut);
  contents.on('will-attach-webview', event => event.preventDefault());
  contents.on('will-frame-navigate', (event, url, _sameDocument, isMainFrame) => {
    if (!(event.isMainFrame ?? isMainFrame) && !sameOrigin(event.url ?? url)) event.preventDefault();
  });
  contents.on('will-navigate', (event, url) => {
    const target = event.url ?? url;
    if (sameOrigin(target)) return;
    event.preventDefault();
    openExternal(target);
  });
  contents.on('will-redirect', (event, url, _sameDocument, isMainFrame) => {
    if (sameOrigin(event.url ?? url)) return;
    event.preventDefault();
    if (event.isMainFrame ?? isMainFrame) {
      showOffline('Sunucu, yapılandırılan adresin dışında bir konuma yönlendirdi.');
    }
  });
  contents.setWindowOpenHandler(({ url }) => {
    if (viewAllowed() && sameOrigin(url)) {
      setImmediate(() => {
        if (view === remote && viewAllowed()) loadPage(url);
      });
    } else {
      openExternal(url);
    }
    return { action: 'deny' };
  });
  contents.on('did-start-navigation', (event, url, _sameDocument, isMainFrame) => {
    const target = event.url ?? url;
    if ((event.isMainFrame ?? isMainFrame) && sameOrigin(target)) pendingUrl = target;
  });
  const recordNavigation = (target, resetOffline) => {
    if (view !== remote || !sameOrigin(target)) return;
    const url = new URL(target);
    pendingUrl = target;
    currentPath = url.pathname;
    if (resetOffline) offline = null;
    updateDisplay();
  };
  contents.on('did-navigate', (_event, url, status) => {
    if (status >= 500) {
      showOffline(`Sunucu isteği tamamlayamadı (HTTP ${status}).`);
      return;
    }
    recordNavigation(url, true);
  });
  contents.on('did-navigate-in-page', (_event, url, isMainFrame) => {
    if (isMainFrame) recordNavigation(url, false);
  });
  contents.on('did-stop-loading', () => {
    if (view === remote) publish();
  });
  contents.on('did-fail-load', (_event, code, _description, _url, isMainFrame) => {
    if (view === remote && isMainFrame && code !== -3) failNavigation(code);
  });
  contents.on('render-process-gone', () => {
    if (view !== remote) return;
    destroyView();
    showOffline('Sayfa işlemi sonlandı. Sunucuya yeniden bağlanın.');
  });

  return remote;
}

function loadPage(target) {
  if (!win || win.isDestroyed() || !sameOrigin(target) || lockMode || clearing) return;
  pendingUrl = target;
  offline = null;
  try {
    const remote = view || createView();
    const id = ++navigationId;
    updateDisplay();
    remote.webContents.loadURL(target).catch(error => {
      if (view === remote && id === navigationId && error.code !== 'ERR_ABORTED' && error.errno !== -3 && !offline) {
        failNavigation(error.errno);
      }
    });
  } catch {
    destroyView();
    showOffline('Sayfa görünümü başlatılamadı. Yeniden deneyin.');
  }
}

function loginUrl() {
  return new URL('/login', config.server).href;
}

function resumeView() {
  if (!view && !offline) loadPage(pendingUrl || loginUrl());
  updateDisplay();
}

function requestLock() {
  if (lockMode || clearing) return;
  accessId += 1;
  lockMode = config.hasPin ? 'locked' : 'create';
  overlayCovered = true;
  settingsOpen = false;
  syncView();
  for (const item of DOWNLOADS) item.cancel();
  publish();
}

function unlock() {
  lockMode = '';
  lastUnlockAt = Date.now();
  resumeView();
}

async function checkHealth(restart = false) {
  if (healthRequest && !restart) return;
  if (healthRequest) healthRequest.abort();

  const controller = new AbortController();
  healthRequest = controller;
  const timeout = setTimeout(() => controller.abort(), 8000);
  const started = performance.now();
  let status = 'offline';
  let code = null;
  try {
    const response = await fetch(new URL('/health', config.server), {
      signal: controller.signal,
      redirect: 'manual',
      cache: 'no-store'
    });
    code = response.status;
    status = response.ok ? 'online' : 'degraded';
    if (response.body) void response.body.cancel().catch(() => {});
  } catch {
    // Ağ ve zaman aşımı hataları bağlantı durumuyla gösterilir.
  } finally {
    clearTimeout(timeout);
    if (healthRequest === controller) {
      healthRequest = undefined;
      health = {
        status,
        code,
        latency: Math.round(performance.now() - started),
        checkedAt: new Date().toISOString()
      };
      publish();
    }
  }
}

function configureSession() {
  adminSession = session.fromPartition(PARTITION);
  adminSession.setPermissionCheckHandler(() => false);
  adminSession.setPermissionRequestHandler((_contents, _permission, callback) => callback(false));
  adminSession.on('will-download', (event, item, contents) => {
    const chain = item.getURLChain();
    const proposed = parseLink(item.getURL());
    const localBlob = proposed?.protocol === 'blob:' && proposed.origin === config.server;
    if (!viewAllowed() || contents !== view?.webContents
      || (!localBlob && (chain.length === 0 || !chain.every(sameOrigin)))) {
      event.preventDefault();
      return;
    }

    item.setSaveDialogOptions({
      title: 'Dosyayı Kaydet',
      buttonLabel: 'Kaydet',
      nameFieldLabel: 'Dosya adı'
    });
    DOWNLOADS.add(item);
    toast('Dosya indirme işlemi başlatıldı.', 'info');
    item.once('done', (_event, result) => {
      DOWNLOADS.delete(item);
      if (result === 'completed') toast('Dosya kaydedildi.');
      else if (result === 'cancelled') toast('İndirme iptal edildi.', 'info');
      else toast('Dosya indirilemedi.', 'error');
    });
  });
}

async function clearAdminSession() {
  for (const item of DOWNLOADS) item.cancel();
  await destroyView();
  await adminSession.closeAllConnections();
  await adminSession.clearData({ avoidClosingConnections: false });
  await adminSession.clearAuthCache();
  await adminSession.cookies.flushStore();
}

async function confirmAction(message, detail, confirmLabel) {
  const result = await dialog.showMessageBox(win, {
    type: 'warning',
    title: TITLE,
    message,
    detail,
    buttons: ['Vazgeç', confirmLabel],
    defaultId: 0,
    cancelId: 0,
    noLink: true
  });
  return result.response === 1;
}

async function resetSession(recovery) {
  if (clearing || (recovery ? lockMode !== 'locked' : !settingsOpen || Boolean(lockMode))) return;
  clearing = true;
  accessId += 1;
  updateDisplay();
  let completed = false;
  try {
    const confirmed = await confirmAction(
      recovery ? 'Oturum kapatılsın ve ekran kilidi sıfırlansın mı?' : 'Oturum verileri temizlensin mi?',
      'Bu istemcideki STS oturumu kapatılır. Devam etmek için sunucuda yeniden giriş yapmanız gerekir.',
      recovery ? 'Oturumu Kapat ve Sıfırla' : 'Oturum Verilerini Temizle'
    );
    if (!confirmed) return;
    await clearAdminSession();
    if (recovery) config.clearPin();
    currentPath = '';
    offline = null;
    pendingUrl = loginUrl();
    settingsOpen = false;
    completed = true;
  } finally {
    clearing = false;
    if (completed && recovery) unlock();
    else resumeView();
  }
  if (completed) toast(recovery ? 'Oturum kapatıldı ve ekran kilidi sıfırlandı.' : 'Oturum verileri temizlendi.');
}

async function saveSettings(input) {
  if (!settingsOpen || lockMode || clearing) return;
  let server;
  try {
    server = normalizeServer(input?.server);
  } catch {
    return { error: 'Geçerli bir HTTPS sunucu adresi girin. HTTP yalnızca localhost ve 127.0.0.1 için kullanılabilir.' };
  }
  if (!AUTO_LOCK_MINUTES.includes(input?.autoLock)) return { error: 'Geçerli bir otomatik kilit süresi seçin.' };

  const changed = server !== config.server;
  if (changed) {
    clearing = true;
    accessId += 1;
    try {
      await clearAdminSession();
      config.saveSettings(server, input.autoLock);
      currentPath = '';
      offline = null;
      health = null;
      pendingUrl = loginUrl();
      void checkHealth(true);
    } finally {
      clearing = false;
    }
  } else {
    config.saveSettings(server, input.autoLock);
  }
  settingsOpen = false;
  lastUnlockAt = Date.now();
  resumeView();
  toast('Ayarlar kaydedildi.');
}

function verifyPin(input) {
  const result = config.verifyPin(input);
  publish();
  if (!result.ok) return { error: result.retryAt ? 'Deneme sınırına ulaşıldı. Bekleme süresi dolunca yeniden deneyin.' : 'Girilen PIN doğrulanamadı.' };
  return null;
}

function createPin(input) {
  if (!validPin(input?.pin)) return { error: 'PIN 4–8 rakamdan oluşmalıdır.' };
  if (input.pin !== input.confirmation) return { error: 'Girilen PIN değerleri eşleşmiyor.' };
  config.setPin(input.pin);
  publish();
  return null;
}

async function outputDocument(format) {
  if (!viewAllowed() || !currentPath || outputBusy) return;
  const contents = view.webContents;
  const id = accessId;
  const url = contents.getURL();
  const stillAuthorized = () => viewAllowed() && view.webContents === contents
    && accessId === id && contents.getURL() === url;
  outputBusy = true;
  try {
    if (format === 'print') {
      await new Promise(resolve => {
        contents.once('destroyed', resolve);
        contents.print({ printBackground: true }, (success, reason) => {
          contents.removeListener('destroyed', resolve);
          if (stillAuthorized()) {
            if (success) toast('Belge yazdırma kuyruğuna gönderildi.');
            else if (/cancel/i.test(reason || '')) toast('Yazdırma iptal edildi.', 'info');
            else toast('Belge yazdırılamadı.', 'error');
          }
          resolve();
        });
      });
      return;
    }

    const destination = await dialog.showSaveDialog(win, {
      title: 'PDF Olarak Kaydet',
      buttonLabel: 'Kaydet',
      defaultPath: 'STS-belge.pdf',
      filters: [{ name: 'PDF belgesi', extensions: ['pdf'] }]
    });
    if (!stillAuthorized()) return;
    if (destination.canceled || !destination.filePath) {
      toast('PDF kaydetme işlemi iptal edildi.', 'info');
      return;
    }
    const pdf = await contents.printToPDF({ printBackground: true, pageSize: 'A4' });
    if (!stillAuthorized()) return;
    await fs.writeFile(destination.filePath, pdf);
    toast('PDF belgesi kaydedildi.');
  } catch {
    toast(format === 'print' ? 'Belge yazdırılamadı.' : 'PDF belgesi kaydedilemedi.', 'error');
  } finally {
    outputBusy = false;
  }
}

function registerIpc() {
  const handle = (channel, action) => {
    ipcMain.handle(channel, async (event, input) => {
      if (!win || win.isDestroyed() || event.sender !== win.webContents
        || event.senderFrame !== win.webContents.mainFrame || event.senderFrame.url !== SHELL_URL) return;
      try {
        return await action(input);
      } catch {
        return { error: 'İşlem tamamlanamadı. Yeniden deneyin.' };
      }
    });
  };

  handle('shell:get-state', state);
  handle('shell:layout', value => {
    if (Number.isInteger(value) && value > 0 && value < win.getContentSize()[1]) {
      headerHeight = value;
      syncView();
    }
  });
  handle('shell:window', action => {
    if (action === 'minimize') win.minimize();
    if (action === 'maximize') {
      if (win.isMaximized()) win.unmaximize();
      else win.maximize();
    }
    if (action === 'close') win.close();
  });
  handle('shell:set-overlay-open', open => {
    if (typeof open !== 'boolean' || lockMode || clearing) return;
    settingsOpen = open;
    overlayCovered = open;
    if (open) {
      accessId += 1;
      updateDisplay();
    }
    else resumeView();
    return state();
  });
  handle('shell:navigate', action => {
    if (lockMode || settingsOpen || clearing) return;
    if (action === 'reload') {
      void checkHealth();
      if (view && !offline) view.webContents.reload();
      else loadPage(pendingUrl || loginUrl());
    } else if (ROUTES.includes(action)) {
      loadPage(new URL(action, config.server).href);
    } else if (view) {
      const history = view.webContents.navigationHistory;
      if (action === 'back' && history.canGoBack()) history.goBack();
      if (action === 'forward' && history.canGoForward()) history.goForward();
    }
  });
  handle('shell:health', () => { void checkHealth(true); });
  handle('shell:lock', requestLock);
  handle('shell:lock-cancel', () => {
    if (lockMode === 'create') unlock();
  });
  handle('shell:unlock', input => {
    if (clearing) return;
    if (lockMode === 'create') {
      const error = createPin(input);
      if (error) return error;
      lockMode = 'locked';
      publish();
    } else if (lockMode === 'locked') {
      const error = verifyPin(input?.pin);
      if (error) return error;
      unlock();
    }
  });
  handle('shell:pin', input => {
    if (!settingsOpen || lockMode || clearing) return;
    if (input?.action !== 'save' && input?.action !== 'remove') return;
    if (config.hasPin) {
      const error = verifyPin(input.current);
      if (error) return error;
    }
    if (input.action === 'remove') {
      if (!config.hasPin) return;
      config.clearPin();
      publish();
      toast('Ekran kilidi PIN’i kaldırıldı.');
    } else {
      const error = createPin(input);
      if (error) return error;
      toast('Ekran kilidi PIN’i kaydedildi.');
    }
  });
  handle('shell:settings', saveSettings);
  handle('shell:clear-session', () => resetSession(false));
  handle('shell:recover', () => resetSession(true));
  handle('shell:output', format => {
    if (format === 'print' || format === 'pdf') return outputDocument(format);
  });
}

function createWindow() {
  pendingUrl = loginUrl();
  lockMode = config.hasPin ? 'locked' : '';
  overlayCovered = Boolean(lockMode);
  win = new BrowserWindow({
    title: TITLE,
    width: 1280,
    height: 840,
    minWidth: 760,
    minHeight: 570,
    frame: false,
    show: false,
    backgroundColor: '#f5f6f2',
    icon: path.join(__dirname, 'assets', 'sts-logo-icon.png'),
    webPreferences: { ...SECURITY, preload: path.join(__dirname, 'preload.js'), spellcheck: false }
  });
  win.webContents.on('before-input-event', shortcut);
  win.webContents.on('will-frame-navigate', (event, url, _sameDocument, isMainFrame) => {
    const target = event.url ?? url;
    if ((event.isMainFrame ?? isMainFrame)
      || (target !== 'about:blank' && !target?.startsWith(`${OFFLINE_URL}?`))) event.preventDefault();
  });
  win.webContents.on('will-navigate', event => event.preventDefault());
  win.webContents.on('will-redirect', event => event.preventDefault());
  win.webContents.on('will-attach-webview', event => event.preventDefault());
  win.webContents.setWindowOpenHandler(() => ({ action: 'deny' }));
  win.webContents.on('did-finish-load', publish);
  win.on('resize', syncView);
  win.on('maximize', publish);
  win.on('unmaximize', publish);
  win.on('close', destroyView);
  win.on('closed', () => { win = undefined; });
  win.once('ready-to-show', () => win.show());
  win.loadFile(SHELL_FILE).catch(() => {
    dialog.showErrorBox(TITLE, 'Uygulama arayüzü açılamadı.');
    app.quit();
  });
  if (!lockMode) loadPage(pendingUrl);
}

app.setName(TITLE);
if (!app.requestSingleInstanceLock()) {
  app.quit();
} else {
  app.on('second-instance', () => {
    if (!win || win.isDestroyed()) return;
    if (win.isMinimized()) win.restore();
    win.focus();
  });

  app.whenReady().then(() => {
    if (process.platform === 'win32') app.setAppUserModelId(APP_ID);
    Menu.setApplicationMenu(null);
    config = new ConfigStore(app.getPath('userData'));
    configureSession();
    registerIpc();
    createWindow();

    void checkHealth();
    healthTimer = setInterval(() => { void checkHealth(); }, 30_000);
    idleTimer = setInterval(() => {
      const duration = config.autoLock * 60;
      if (duration && config.hasPin && Date.now() - lastUnlockAt >= duration * 1000
        && powerMonitor.getSystemIdleTime() >= duration) requestLock();
    }, 1000);
    powerMonitor.on('lock-screen', () => {
      if (config.hasPin) requestLock();
    });
  }).catch(() => {
    dialog.showErrorBox(TITLE, 'Uygulama başlatılamadı. Yerel ayar dosyasını ve kullanıcı profili izinlerini denetleyin.');
    app.quit();
  });

  app.on('window-all-closed', () => app.quit());
  app.on('before-quit', () => {
    clearInterval(healthTimer);
    clearInterval(idleTimer);
    healthRequest?.abort();
  });
}
