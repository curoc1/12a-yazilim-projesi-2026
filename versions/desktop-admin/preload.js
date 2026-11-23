'use strict';

const { contextBridge, ipcRenderer } = require('electron');

function subscribe(channel, listener) {
  const handler = (_event, value) => listener(value);
  ipcRenderer.on(channel, handler);
  return () => ipcRenderer.removeListener(channel, handler);
}

contextBridge.exposeInMainWorld('sts', {
  getState: () => ipcRenderer.invoke('shell:get-state'),
  setHeaderHeight: value => ipcRenderer.invoke('shell:layout', value),
  windowAction: action => ipcRenderer.invoke('shell:window', action),
  setOverlayOpen: open => ipcRenderer.invoke('shell:set-overlay-open', open),
  navigate: action => ipcRenderer.invoke('shell:navigate', action),
  checkHealth: () => ipcRenderer.invoke('shell:health'),
  lock: () => ipcRenderer.invoke('shell:lock'),
  cancelLockSetup: () => ipcRenderer.invoke('shell:lock-cancel'),
  unlock: input => ipcRenderer.invoke('shell:unlock', input),
  savePin: input => ipcRenderer.invoke('shell:pin', input),
  saveSettings: input => ipcRenderer.invoke('shell:settings', input),
  clearSession: () => ipcRenderer.invoke('shell:clear-session'),
  recover: () => ipcRenderer.invoke('shell:recover'),
  output: format => ipcRenderer.invoke('shell:output', format),
  onState: listener => subscribe('shell:state', listener),
  onToast: listener => subscribe('shell:toast', listener)
});
