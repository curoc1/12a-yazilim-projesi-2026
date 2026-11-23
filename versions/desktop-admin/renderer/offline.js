'use strict';

const params = new URLSearchParams(window.location.search);
const message = params.get('message');
const host = params.get('host');
if (message) document.getElementById('offline-message').textContent = message.slice(0, 300);
if (host) {
  const label = document.getElementById('offline-host');
  label.textContent = host.slice(0, 260);
  label.hidden = false;
}

function send(action) {
  // file: belgelerinde hedef köken yalnızca joker değerle belirtilebilir.
  window.parent.postMessage({ action }, '*');
}

document.getElementById('retry').addEventListener('click', () => send('retry'));
document.getElementById('edit-server').addEventListener('click', () => send('settings'));
