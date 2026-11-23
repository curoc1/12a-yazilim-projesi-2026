'use strict';

const api = window.sts;
const byId = id => document.getElementById(id);
const header = byId('chrome');
const settings = byId('settings');
const lockScreen = byId('lock-screen');
const offlineFrame = byId('offline-frame');
const navButtons = [...document.querySelectorAll('[data-nav]')];
const outputButtons = [...document.querySelectorAll('[data-output]')];
const localeTime = new Intl.DateTimeFormat('tr-TR', { dateStyle: 'short', timeStyle: 'medium' });
const defaultHealthTitle = 'Sunucu durumunu denetle';
let model;
let offlineUrl = '';
let noticeTimer;
let overlayPending = false;
let settingsBusy = false;
let pinBusy = false;
let lockBusy = false;

function showError(id, message = '') {
  const error = byId(id);
  error.textContent = message;
  error.hidden = !message;
}

async function run(action, errorId) {
  let message;
  try {
    message = (await action())?.error;
  } catch {
    message = 'İşlem tamamlanamadı. Yeniden deneyin.';
  }
  if (message && errorId) showError(errorId, message);
  else if (message) showNotice({ message, type: 'error' });
  return !message;
}

function showNotice({ message, type }) {
  const notice = byId('notice');
  clearTimeout(noticeTimer);
  notice.textContent = message;
  notice.dataset.type = type;
  notice.hidden = false;
  noticeTimer = setTimeout(() => { notice.hidden = true; }, 5000);
}

function renderHealth(value) {
  const button = byId('health');
  const labels = { online: 'Çevrimiçi', degraded: 'Kısıtlı', offline: 'Çevrimdışı' };
  const label = value ? labels[value.status] : 'Denetleniyor';
  let details = defaultHealthTitle;
  if (value) {
    const code = value.code === null ? 'HTTP yanıtı alınamadı' : `HTTP ${value.code}`;
    details = `${label} · ${code} · ${value.latency} ms · ${localeTime.format(new Date(value.checkedAt))}. Yeniden denetle.`;
  }
  button.dataset.status = value?.status || 'pending';
  button.title = details;
  button.setAttribute('aria-label', details);
  byId('health-label').textContent = label;
}

function syncWait() {
  if (!model) return;
  const seconds = Math.max(0, Math.ceil((model.retryAt - Date.now()) / 1000));
  const waitText = seconds ? `Yeniden denemek için ${seconds} saniye bekleyin.` : '';
  for (const id of ['lock-wait', 'pin-wait']) {
    byId(id).hidden = !seconds;
    byId(id).textContent = waitText;
  }
  const locked = model.lockMode === 'locked';
  byId('lock-pin').disabled = lockBusy || (locked && seconds > 0);
  byId('lock-confirm').disabled = lockBusy;
  byId('lock-submit').disabled = lockBusy || (locked && seconds > 0);
  byId('cancel-lock').disabled = lockBusy;
  byId('recover').disabled = lockBusy;
  byId('pin-save').disabled = pinBusy || seconds > 0;
  byId('pin-remove').disabled = pinBusy || seconds > 0;
  byId('current-pin').disabled = pinBusy || seconds > 0;
  byId('new-pin').disabled = pinBusy;
  byId('repeat-pin').disabled = pinBusy;
  byId('settings-form').querySelector('fieldset').disabled = settingsBusy;
  byId('close-settings').disabled = settingsBusy || pinBusy;
  byId('clear-session').disabled = settingsBusy || pinBusy;
}

function renderSettings(next, previous) {
  if (!next.settingsOpen) {
    if (settings.open) {
      settings.close();
      byId('pin-form').reset();
    }
    return;
  }

  if (!settings.open) {
    byId('server').value = next.server;
    byId('auto-lock').value = String(next.autoLock);
    for (const id of ['settings-error', 'pin-error', 'session-error']) showError(id);
    settings.showModal();
  }
  if (!next.hasPin || next.hasPin !== previous?.hasPin) byId('auto-lock').value = String(next.autoLock);
  byId('auto-lock').disabled = !next.hasPin;
  byId('auto-hint').textContent = next.hasPin
    ? 'Süre, Windows’taki klavye ve fare hareketsizliğine göre ölçülür.'
    : 'Otomatik kilidi etkinleştirmek için önce PIN belirleyin.';
  byId('current-pin-wrap').hidden = !next.hasPin;
  byId('pin-remove').hidden = !next.hasPin;
  byId('pin-save').textContent = next.hasPin ? 'PIN’i Değiştir' : 'PIN Oluştur';
}

function renderLock(mode) {
  if (!mode) {
    if (lockScreen.open) {
      lockScreen.close();
      byId('lock-form').reset();
    }
    return;
  }

  const creating = mode === 'create';
  byId('lock-title').textContent = creating ? 'Ekran kilidi PIN’i oluşturun' : 'Ekran kilitli';
  byId('lock-description').textContent = creating
    ? 'Ekran kilidini kullanmak için 4–8 rakamdan oluşan bir PIN belirleyin.'
    : 'Devam etmek için ekran kilidi PIN’inizi girin.';
  byId('lock-pin').autocomplete = creating ? 'new-password' : 'current-password';
  byId('lock-confirm-wrap').hidden = !creating;
  byId('lock-submit').textContent = creating ? 'PIN Oluştur ve Kilitle' : 'Kilidi Aç';
  byId('cancel-lock').hidden = !creating;
  byId('recover').hidden = creating;
  if (!lockScreen.open) lockScreen.showModal();
}

function renderOffline(next) {
  offlineFrame.hidden = !next.offline || Boolean(next.lockMode) || next.settingsOpen;
  if (!next.offline) {
    if (offlineUrl) {
      offlineFrame.removeAttribute('src');
      offlineUrl = '';
    }
    return;
  }

  const query = new URLSearchParams({ host: next.host, message: next.offline.message });
  const url = `offline.html?${query}`;
  if (offlineUrl !== url) {
    offlineUrl = url;
    offlineFrame.src = url;
  }
}

function render(next) {
  const previous = model;
  model = next;
  const disabled = Boolean(next.lockMode || next.settingsOpen);
  byId('host').textContent = next.host;
  byId('host').title = next.host;
  byId('health').disabled = disabled;
  byId('lock').disabled = disabled;
  byId('open-settings').disabled = disabled;
  const maximize = byId('maximize');
  const maximizeLabel = next.maximized ? 'Önceki boyuta geri yükle' : 'Ekranı kapla';
  maximize.title = maximizeLabel;
  maximize.setAttribute('aria-label', maximizeLabel);
  maximize.firstElementChild.className = next.maximized ? 'icon restore' : 'icon maximize';

  for (const button of navButtons) {
    const route = button.dataset.nav;
    button.disabled = disabled || (route === 'back' && (next.offline || !next.canBack))
      || (route === 'forward' && (next.offline || !next.canForward));
    if (route.startsWith('/') && (next.currentPath === route || next.currentPath.startsWith(`${route}/`))) {
      button.setAttribute('aria-current', 'page');
    } else {
      button.removeAttribute('aria-current');
    }
  }
  for (const button of outputButtons) button.disabled = disabled || !next.currentPath || Boolean(next.offline);

  const hadOverlay = settings.open || lockScreen.open;
  renderHealth(next.health);
  renderSettings(next, previous);
  if (next.lockMode !== previous?.lockMode) showError('lock-error');
  renderLock(next.lockMode);
  renderOffline(next);
  syncWait();
  if (hadOverlay && !settings.open && !lockScreen.open) void run(() => api.setOverlayOpen(false));
}

async function showSettings() {
  if (overlayPending || !model || model.lockMode || model.settingsOpen) return;
  overlayPending = true;
  await run(() => api.setOverlayOpen(true));
  overlayPending = false;
}

function closeSettings() {
  if (settingsBusy || pinBusy) return;
  settings.close();
  byId('pin-form').reset();
  void run(() => api.setOverlayOpen(false));
}

function pinInput(id) {
  return byId(id).value;
}

for (const button of document.querySelectorAll('[data-window]')) {
  button.addEventListener('click', () => run(() => api.windowAction(button.dataset.window)));
}
for (const button of navButtons) {
  button.addEventListener('click', () => run(() => api.navigate(button.dataset.nav)));
}
for (const button of outputButtons) {
  button.addEventListener('click', () => run(() => api.output(button.dataset.output)));
}
byId('health').addEventListener('click', () => run(api.checkHealth));
byId('lock').addEventListener('click', () => run(api.lock));
byId('open-settings').addEventListener('click', showSettings);
byId('close-settings').addEventListener('click', closeSettings);
settings.addEventListener('cancel', event => {
  event.preventDefault();
  closeSettings();
});
byId('default-server').addEventListener('click', () => {
  byId('server').value = model.defaultServer;
  byId('server').focus();
});
byId('settings-form').addEventListener('submit', async event => {
  event.preventDefault();
  if (settingsBusy || pinBusy) return;
  showError('settings-error');
  const input = { server: byId('server').value, autoLock: Number(byId('auto-lock').value) };
  settingsBusy = true;
  syncWait();
  await run(() => api.saveSettings(input), 'settings-error');
  settingsBusy = false;
  syncWait();
});

async function updatePin(action) {
  if (pinBusy || settingsBusy || Date.now() < model.retryAt) return;
  showError('pin-error');
  const input = { action, current: pinInput('current-pin') };
  if (action === 'save') {
    input.pin = pinInput('new-pin');
    input.confirmation = pinInput('repeat-pin');
  }
  pinBusy = true;
  syncWait();
  const ok = await run(() => api.savePin(input), 'pin-error');
  if (ok) byId('pin-form').reset();
  else byId('current-pin').value = '';
  pinBusy = false;
  syncWait();
}
byId('pin-form').addEventListener('submit', event => {
  event.preventDefault();
  void updatePin('save');
});
byId('pin-remove').addEventListener('click', () => updatePin('remove'));
byId('clear-session').addEventListener('click', async () => {
  if (settingsBusy || pinBusy) return;
  settingsBusy = true;
  showError('session-error');
  syncWait();
  await run(api.clearSession, 'session-error');
  settingsBusy = false;
  syncWait();
});

lockScreen.addEventListener('cancel', event => {
  event.preventDefault();
  if (model.lockMode === 'create' && !lockBusy) void run(api.cancelLockSetup, 'lock-error');
});
byId('cancel-lock').addEventListener('click', () => run(api.cancelLockSetup, 'lock-error'));
byId('lock-form').addEventListener('submit', async event => {
  event.preventDefault();
  if (lockBusy || (model.lockMode === 'locked' && Date.now() < model.retryAt)) return;
  const input = { pin: pinInput('lock-pin'), confirmation: pinInput('lock-confirm') };
  lockBusy = true;
  showError('lock-error');
  syncWait();
  await run(() => api.unlock(input), 'lock-error');
  byId('lock-form').reset();
  lockBusy = false;
  syncWait();
  if (lockScreen.open) byId('lock-pin').focus();
});
byId('recover').addEventListener('click', async () => {
  if (lockBusy) return;
  lockBusy = true;
  showError('lock-error');
  syncWait();
  await run(api.recover, 'lock-error');
  lockBusy = false;
  syncWait();
});

window.addEventListener('message', event => {
  if (event.source !== offlineFrame.contentWindow || !['null', window.location.origin].includes(event.origin)
    || offlineFrame.hidden || !model?.offline) return;
  if (event.data?.action === 'retry') void run(() => api.navigate('reload'));
  if (event.data?.action === 'settings') void showSettings();
});

for (const form of document.forms) form.noValidate = true;
const resize = new ResizeObserver(() => {
  void run(() => api.setHeaderHeight(Math.ceil(header.getBoundingClientRect().height)));
});
resize.observe(header);
api.onState(render);
api.onToast(showNotice);
void run(async () => {
  const initial = await api.getState();
  if (initial && !model) render(initial);
});
setInterval(syncWait, 250);
