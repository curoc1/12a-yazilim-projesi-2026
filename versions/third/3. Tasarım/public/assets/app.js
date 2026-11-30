'use strict';

(() => {
    const select = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const liveMessage = document.createElement('span');
    liveMessage.className = 'sr-only';
    liveMessage.setAttribute('role', 'status');
    document.body.append(liveMessage);

    async function getJson(url) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('İstek tamamlanamadı.');
        return response.json();
    }

    select('[data-reveal-password]').forEach(button => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        button.hidden = false;
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
        });
    });

    // Ignore a late response after another request, manual entry or a guardian change.
    const passwordRequests = new WeakMap();
    async function fillPassword(input) {
        if (passwordRequests.has(input)) return;
        const request = Symbol();
        const previous = input.value;
        const field = input.closest('.field');
        field?.querySelector('.password-error')?.remove();
        passwordRequests.set(input, request);
        try {
            const { password } = await getJson('/api/password-generate');
            if (passwordRequests.get(input) !== request || input.value !== previous) return;
            if (typeof password !== 'string' || !/^[1-9A-Za-z][0-9A-Za-z]{7}$/.test(password)) {
                throw new Error('Geçersiz şifre.');
            }
            input.value = password;
            input.dispatchEvent(new Event('input', { bubbles: true }));
        } catch {
            if (passwordRequests.get(input) === request) {
                const message = document.createElement('small');
                message.className = 'password-error';
                message.setAttribute('role', 'status');
                message.textContent = 'Şifre üretilemedi. Tekrar deneyin veya şifreyi kendiniz girin.';
                field?.append(message);
            }
        } finally {
            if (passwordRequests.get(input) === request) passwordRequests.delete(input);
        }
    }

    function prefill(root) {
        select('[data-auto-password]', root).forEach(input => {
            if (!input.value && !input.closest('.is-hidden, details:not([open]), [data-form-retry]')) fillPassword(input);
        });
    }
    prefill(document);
    select('details').forEach(details => details.addEventListener('toggle', () => {
        if (details.open) prefill(details);
    }));
    select('[data-generate-password]').forEach(button => {
        const input = document.getElementById(button.dataset.generatePassword);
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await fillPassword(input);
                input.focus();
            } finally {
                button.disabled = false;
            }
        });
    });

    function copyWithSelection(value, button) {
        const field = document.createElement('textarea');
        field.className = 'sr-only';
        field.value = value;
        document.body.append(field);
        try {
            field.select();
            return document.execCommand('copy');
        } finally {
            field.remove();
            button.focus();
        }
    }

    select('[data-copy-from], [data-copy-text]').forEach(button => {
        const original = button.textContent;
        let timer;
        button.addEventListener('click', async () => {
            const input = document.getElementById(button.dataset.copyFrom || '');
            const value = input ? input.value : button.dataset.copyText;
            if (!value) return;
            let copied = false;
            try {
                await navigator.clipboard.writeText(value);
                copied = true;
            } catch {
                try { copied = copyWithSelection(value, button); } catch { copied = false; }
            }
            const message = copied ? 'Kopyalandı' : 'Kopyalanamadı';
            if (!copied && input) input.select();
            button.textContent = message;
            liveMessage.textContent = message;
            button.classList.toggle('is-copied', copied);
            clearTimeout(timer);
            timer = setTimeout(() => {
                button.textContent = original;
                button.classList.remove('is-copied');
            }, 1800);
        });
    });

    function normalizePhone(value) {
        const digits = value.replace(/\D/g, '');
        return digits.replace(/^(?:0090|90(?=5)|0)/, '').slice(0, 10);
    }
    select('[data-phone-input]').forEach(input => {
        input.addEventListener('input', () => {
            const normalized = normalizePhone(input.value);
            if (normalized !== input.value) input.value = normalized;
        });
    });

    select('[data-student-guardian-form]').forEach(form => {
        const phone = form.querySelector('[data-guardian-lookup]');
        const name = form.querySelector('[data-guardian-name]');
        const banner = form.querySelector('[data-guardian-banner]');
        const passwordWrap = form.querySelector('[data-guardian-password-wrap]');
        const password = passwordWrap?.querySelector('input');
        const initialPhone = normalizePhone(form.dataset.originalPhone ?? (form.hasAttribute('data-form-retry') ? '' : phone.value));
        let originalName = form.dataset.originalGuardianName ?? name.value;
        let searched = '';
        let timer;
        let revision = 0;

        function notice(message = '', state = '') {
            banner.textContent = message;
            banner.className = 'guardian-lookup-banner ' + (message ? state : 'is-hidden');
        }

        function showPassword(visible) {
            if (!passwordWrap || !password) return;
            passwordWrap.classList.toggle('is-hidden', !visible);
            password.disabled = !visible;
            if (!visible) {
                passwordRequests.delete(password);
                password.value = '';
            } else if (password.hasAttribute('data-auto-password') && !password.value && !form.hasAttribute('data-form-retry')) {
                fillPassword(password);
            }
        }

        async function lookup() {
            const number = normalizePhone(phone.value);
            if (!/^5\d{9}$/.test(number) || number === initialPhone || number === searched) return;
            searched = number;
            const current = revision;
            notice('Veli kaydı aranıyor…');
            try {
                const data = await getJson('/api/guardians/lookup?phone=' + encodeURIComponent(number));
                if (revision !== current) return;
                if (!data.valid) {
                    showPassword(false);
                    const message = data.message || 'Geçerli bir veli telefonu girin.';
                    phone.setCustomValidity(message);
                    notice(message, 'field-warning');
                    return;
                }
                if (data.found && data.guardian) {
                    const guardian = data.guardian;
                    const children = (guardian.children || []).map(child =>
                        child.full_name + (child.class_name ? ' (' + child.class_name + ')' : '')
                    );
                    name.value = guardian.full_name;
                    name.readOnly = true;
                    showPassword(false);
                    notice('Kayıtlı Veli Bulundu: ' + guardian.full_name + (children.length ? ' · ' + children.join(', ') : ''), 'is-found');
                } else {
                    showPassword(true);
                    notice('Bu telefonla kayıtlı veli yok. Kaydettiğinizde yeni veli hesabı açılacak.', 'is-new');
                }
            } catch {
                if (revision !== current) return;
                searched = '';
                showPassword(true);
                notice('Veli kaydı sorgulanamadı. Numarayı kontrol edin veya veli bilgilerini girin.');
            }
        }

        name.addEventListener('input', () => {
            if (phone.value === initialPhone) originalName = name.value;
        });
        phone.addEventListener('input', () => {
            clearTimeout(timer);
            revision++;
            searched = '';
            phone.setCustomValidity('');
            if (name.readOnly || (initialPhone && name.value === originalName)) name.value = '';
            name.readOnly = false;
            notice();
            if (initialPhone && phone.value === initialPhone) {
                name.value = originalName;
                showPassword(false);
                return;
            }
            showPassword(initialPhone === '' || /^5\d{9}$/.test(phone.value));
            timer = setTimeout(lookup, 250);
        });
        phone.addEventListener('blur', lookup);
        if (form.hasAttribute('data-form-retry') && normalizePhone(phone.value) !== initialPhone) {
            lookup();
        }
    });

    select('[data-dept-filter]').forEach(department => {
        const classes = document.getElementById(department.dataset.deptFilter);
        const options = Array.from(classes.options);
        const empty = new Option('Bu alanda henüz sınıf tanımlı değil', '');
        empty.disabled = true;
        empty.dataset.emptyPlaceholder = '';
        function syncClasses() {
            empty.remove();
            const previous = classes.value;
            const visible = options.filter(option => {
                const show = !department.value || !option.dataset.deptId || option.dataset.deptId === department.value;
                option.disabled = !show;
                option.hidden = !show;
                return show;
            });
            classes.setCustomValidity(visible.length ? '' : 'Bu alanda henüz sınıf tanımlı değil.');
            if (visible.length) {
                classes.value = visible.some(option => option.value === previous) ? previous : visible[0].value;
            } else {
                classes.add(empty);
                empty.selected = true;
            }
        }
        department.addEventListener('change', syncClasses);
        syncClasses();
    });

    select('[data-table-filter]').forEach(input => {
        const list = document.getElementById(input.dataset.tableFilter);
        if (!list) return;
        const control = input.closest('[data-filter-control]');
        if (control) control.hidden = false;
        const status = document.querySelector('[data-filter-status="' + list.id + '"]');
        const rows = select('tbody tr, [data-filter-row]', list);
        input.addEventListener('input', () => {
            const query = input.value.trim().toLocaleLowerCase('tr');
            let count = 0;
            rows.forEach(row => {
                const text = row.dataset.filterText || row.textContent;
                row.hidden = !text.toLocaleLowerCase('tr').includes(query);
                if (!row.hidden) count++;
            });
            if (status) status.textContent = query ? (count ? count + ' kayıt bulundu.' : 'Eşleşen kayıt yok.') : '';
        });
    });

    select('[data-mobile-records]').forEach(table => {
        const headers = Array.from(table.tHead.rows[0].cells);
        const rows = Array.from(table.tBodies[0].rows);
        if (!rows.every(row => row.cells.length === headers.length)) return;
        rows.forEach(row => Array.from(row.cells).forEach((cell, index) => {
            const label = document.createElement('span');
            label.className = 'mobile-cell-label';
            label.setAttribute('aria-hidden', 'true');
            label.textContent = headers[index].textContent.trim();
            cell.prepend(label);
        }));
        table.classList.add('record-layout');
    });

    select('[data-print-page]').forEach(button => button.addEventListener('click', () => window.print()));
})();

document.querySelectorAll('[data-student-guardian-form][data-school-id], form:has(#teacher-email), form:has(#off-email)').forEach(form => {
    for (const name of (form.dataset.schoolId ? ['email', 'student_no', 'phone'] : ['email'])) {
        const field = form.elements.namedItem(name);
        if (!field) continue;
        const hint = document.createElement('small');
        hint.id = field.id + '-check';
        hint.setAttribute('role', 'status');
        field.after(hint);
        field.setAttribute('aria-describedby', hint.id);
        let revision = 0;
        let timer;
        field.addEventListener('input', () => {
            revision++;
            clearTimeout(timer);
            hint.textContent = field.validity.typeMismatch ? 'E-postayı ad@ornek.com biçiminde yazın.' : '';
            if (!hint.textContent) timer = setTimeout(checkValue, 500);
        });
        field.addEventListener('blur', () => {
            clearTimeout(timer);
            if (!field.validity.typeMismatch) checkValue();
        });
        async function checkValue() {
            const value = field.value.trim();
            if (!value) return;
            const check = ++revision;
            const query = new URLSearchParams({type: name, value, school_id: form.dataset.schoolId});
            try {
                const response = await fetch('/api/check-unique?' + query, {cache: 'no-store'});
                if (!response.ok) return;
                const result = await response.json();
                if (revision === check) hint.textContent = result.message || '';
            } catch { /* The server validates again on submission. */ }
        }
    }
});
document.querySelectorAll('[data-auto-password], [data-password-rules]').forEach(input => {
    const hint = document.createElement('small');
    hint.id = input.id + '-rules';
    hint.setAttribute('aria-live', 'polite');
    input.setAttribute('aria-describedby', hint.id);
    hint.textContent = '8–72 karakter kullanın. İlk karakter 0 olamaz.';
    input.closest('.field')?.append(hint);
    input.addEventListener('input', () => {
        const value = input.value.trim();
        const length = new TextEncoder().encode(value).length;
        const invalid = value !== '' && (length < 8 || length > 72 || value.startsWith('0'));
        hint.textContent = invalid ? 'Şifre 8–72 karakter olmalı ve 0 ile başlamamalı.' :
            (input.value ? 'Şifre kurallara uygun.' : '8–72 karakter kullanın. İlk karakter 0 olamaz.');
        hint.classList.toggle('field-warning', invalid);
        if (invalid) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
        input.setCustomValidity(invalid ? hint.textContent : '');
    });
});

document.querySelector('[data-form-error]')?.focus();
