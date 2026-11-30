(() => {
    const form = document.querySelector('[data-audit-filters]');
    const panel = document.querySelector('[data-audit-results]');
    if (!form || !panel) return;

    const content = panel.querySelector('[data-audit-content]');
    const skeleton = panel.querySelector('[data-audit-skeleton]');
    const error = panel.querySelector('[data-audit-error]');
    const status = form.querySelector('[data-audit-status]');
    const textInputs = 'input[type="text"], input[type="search"]';
    let delay;
    let request;

    function filterUrl() {
        const url = new URL(form.getAttribute('action'), window.location.href);
        for (const [key, raw] of new FormData(form)) {
            const value = raw.trim();
            if (value && !(key === 'category' && value === 'all')) url.searchParams.set(key, value);
        }
        const size = panel.querySelector('[data-audit-footer]').dataset.perPage;
        if (size !== '50') url.searchParams.set('per_page', size);
        return url;
    }

    async function update(url, reset) {
        const controller = new AbortController();
        request = controller;
        panel.setAttribute('aria-busy', 'true');
        error.hidden = true;
        status.textContent = 'Kayıtlar güncelleniyor.';
        const loading = window.setTimeout(() => {
            content.hidden = true;
            skeleton.hidden = false;
        }, 120);

        try {
            const response = await fetch(url, {signal: controller.signal, cache: 'no-store'});
            if (response.redirected && new URL(response.url).pathname === '/login') {
                window.location.assign('/login');
                return;
            }
            if (!response.ok) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (controller.signal.aborted) return;
            const nextContent = page.querySelector('[data-audit-content]');
            const nextForm = page.querySelector('[data-audit-filters]');
            const nextFooter = page.querySelector('[data-audit-footer]');
            if (!nextContent || !nextForm || !nextFooter) throw new Error();
            const hadPageFocus = document.activeElement?.hasAttribute('data-audit-page');
            const hadSizeFocus = document.activeElement?.hasAttribute('data-audit-size');

            for (const select of form.querySelectorAll('select')) {
                const next = nextForm.elements.namedItem(select.name);
                for (const option of select.options) {
                    const match = [...next.options].find(item => item.value === option.value);
                    if (match && option.textContent !== match.textContent) option.textContent = match.textContent;
                }
            }
            if (reset) {
                for (const field of form.querySelectorAll('input[name], select[name]')) {
                    field.value = nextForm.elements.namedItem(field.name).value;
                }
            }
            const summary = document.querySelector('[data-log-summary]');
            const nextSummary = page.querySelector('[data-log-summary]');
            if (summary && nextSummary) summary.replaceChildren(...nextSummary.childNodes);
            content.replaceChildren(...nextContent.childNodes);
            panel.querySelector('[data-audit-footer]').replaceWith(nextFooter);
            form.querySelector('[data-audit-clear]').href = nextForm.querySelector('[data-audit-clear]').href;
            history.replaceState(history.state, '', url);
            const menuSelector = 'a[aria-current="page"][href^="/admin/audit"]';
            const activeLink = document.querySelector(menuSelector);
            const nextLink = page.querySelector(menuSelector);
            if (activeLink && nextLink) activeLink.href = nextLink.getAttribute('href');
            status.textContent = nextFooter.querySelector('.audit-footer__range').textContent.trim();
            if (hadPageFocus) nextFooter.querySelector('[aria-current="page"]')?.focus({preventScroll:true});
            if (hadSizeFocus) nextFooter.querySelector('[aria-current="true"]')?.focus({preventScroll:true});
        } catch {
            if (!controller.signal.aborted) {
                error.hidden = false;
                status.textContent = '';
            }
        } finally {
            window.clearTimeout(loading);
            if (request === controller) {
                request = null;
                panel.setAttribute('aria-busy', 'false');
                skeleton.hidden = true;
                content.hidden = false;
            }
        }
    }

    function schedule(url, wait = 0, reset = false) {
        window.clearTimeout(delay);
        request?.abort();
        delay = window.setTimeout(() => update(url, reset), wait);
    }

    form.addEventListener('input', event => {
        if (event.target.matches(textInputs) && !event.isComposing) schedule(filterUrl(), 300);
    });
    form.addEventListener('compositionend', () => schedule(filterUrl(), 300));
    form.addEventListener('change', event => {
        if (!event.target.matches(textInputs)) schedule(filterUrl());
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        schedule(filterUrl());
    });

    function follow(event) {
        const link = event.target.closest('[data-audit-clear], [data-audit-page], [data-audit-size]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const size = link.dataset.auditSize;
        const url = size ? filterUrl() : new URL(link.href);
        if (size) url.searchParams.set('per_page', size);
        schedule(url, 0, link.hasAttribute('data-audit-clear'));
    }

    form.addEventListener('click', follow);
    panel.addEventListener('click', follow);
})();
