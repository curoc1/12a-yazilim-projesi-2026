'use strict';

const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');

const DEFAULT_SERVER = 'https://stajtakipsistemi.com';
const AUTO_LOCK_MINUTES = Object.freeze([0, 5, 10, 15, 30]);
const PIN_PATTERN = /^[0-9]{4,8}$/;
const MAX_ATTEMPTS = 5;
const DELAY_MS = 30_000;

function normalizeServer(input) {
  if (typeof input !== 'string' || input.length > 2048) throw new Error('Geçersiz sunucu adresi.');
  const value = input.trim();
  if (!/^https?:\/\/[^/?#\\\s]+\/?$/i.test(value) || value.includes('@')) {
    throw new Error('Sunucu adresini yalnızca protokol, alan adı ve varsa bağlantı noktasıyla girin.');
  }

  let url;
  try {
    url = new URL(value);
  } catch {
    throw new Error('Geçersiz sunucu adresi.');
  }
  const local = /^http:\/\/(localhost|127\.0\.0\.1)(?::[0-9]+)?\/?$/i.test(value);
  if (url.protocol !== 'https:' && !(url.protocol === 'http:' && local)) {
    throw new Error('HTTPS kullanın. HTTP yalnızca localhost ve 127.0.0.1 için kullanılabilir.');
  }
  return url.origin;
}

function validPin(value) {
  return typeof value === 'string' && PIN_PATTERN.test(value);
}

class ConfigStore {
  constructor(directory) {
    this.file = path.join(directory, 'desktop-admin.json');
    this.data = { server: DEFAULT_SERVER, autoLock: 0, pin: null, attempts: 0, retryAt: 0 };

    let contents;
    try {
      contents = fs.readFileSync(this.file, 'utf8');
    } catch (error) {
      if (error.code === 'ENOENT') return;
      throw error;
    }

    const stored = JSON.parse(contents);
    const pin = stored.pin;
    if (pin !== null && (!pin || typeof pin.salt !== 'string' || typeof pin.hash !== 'string'
      || !/^[a-f0-9]{32}$/.test(pin.salt) || !/^[a-f0-9]{128}$/.test(pin.hash))) {
      throw new Error('PIN kaydı okunamadı.');
    }
    if (!AUTO_LOCK_MINUTES.includes(stored.autoLock)
      || !Number.isInteger(stored.attempts) || stored.attempts < 0 || stored.attempts >= MAX_ATTEMPTS
      || !Number.isSafeInteger(stored.retryAt) || stored.retryAt < 0) {
      throw new Error('Uygulama ayarları okunamadı.');
    }
    this.data = {
      server: normalizeServer(stored.server),
      autoLock: stored.autoLock,
      pin,
      attempts: stored.attempts,
      retryAt: stored.retryAt
    };
  }

  get server() { return this.data.server; }
  get autoLock() { return this.data.autoLock; }
  get hasPin() { return this.data.pin !== null; }
  get retryAt() { return this.data.retryAt; }

  write(changes) {
    const updated = { ...this.data, ...changes };
    const temporary = `${this.file}.${process.pid}.tmp`;
    fs.mkdirSync(path.dirname(this.file), { recursive: true, mode: 0o700 });
    try {
      fs.writeFileSync(temporary, JSON.stringify(updated, null, 2) + '\n', { mode: 0o600 });
      fs.renameSync(temporary, this.file);
    } finally {
      fs.rmSync(temporary, { force: true });
    }
    this.data = updated;
  }

  saveSettings(server, autoLock) {
    if (!AUTO_LOCK_MINUTES.includes(autoLock)) throw new Error('Geçersiz otomatik kilit süresi.');
    this.write({ server: normalizeServer(server), autoLock: this.hasPin ? autoLock : 0 });
  }

  setPin(value) {
    if (!validPin(value)) throw new Error('PIN 4–8 rakamdan oluşmalıdır.');
    const salt = crypto.randomBytes(16);
    const hash = crypto.scryptSync(value, salt, 64).toString('hex');
    this.write({ pin: { salt: salt.toString('hex'), hash }, attempts: 0, retryAt: 0 });
  }

  clearPin() {
    this.write({ pin: null, autoLock: 0, attempts: 0, retryAt: 0 });
  }

  verifyPin(value) {
    const now = Date.now();
    if (now < this.retryAt) return { ok: false, retryAt: this.retryAt };
    if (!this.hasPin || !validPin(value)) return { ok: false, retryAt: 0 };

    const { salt, hash } = this.data.pin;
    const candidate = crypto.scryptSync(value, Buffer.from(salt, 'hex'), 64);
    if (crypto.timingSafeEqual(candidate, Buffer.from(hash, 'hex'))) {
      if (this.data.attempts || this.retryAt) this.write({ attempts: 0, retryAt: 0 });
      return { ok: true };
    }

    const attempts = this.data.attempts + 1;
    const retryAt = attempts === MAX_ATTEMPTS ? now + DELAY_MS : 0;
    this.write({ attempts: retryAt ? 0 : attempts, retryAt });
    return { ok: false, retryAt };
  }
}

module.exports = { ConfigStore, DEFAULT_SERVER, normalizeServer, validPin, AUTO_LOCK_MINUTES };
