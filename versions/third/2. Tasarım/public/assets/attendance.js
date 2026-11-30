let pendingMonth;

document.addEventListener('click', async event => {
    const link = event.target.closest('[data-attendance-month]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const calendar = link.closest('#attendance-calendar');
    const status = calendar.querySelector('.calendar-status');
    event.preventDefault();
    pendingMonth?.abort();
    const request = new AbortController();
    pendingMonth = request;

    const monthUrl = new URL(link.href);
    const fragment = new URL(monthUrl);
    fragment.searchParams.set('fragment', 'attendance');
    calendar.setAttribute('aria-busy', 'true');
    status.hidden = true;
    try {
        const response = await fetch(fragment, {signal: request.signal, cache: 'no-store'});
        if (response.redirected && new URL(response.url).pathname === '/login') {
            window.location.assign(monthUrl);
            return;
        }
        if (!response.ok) throw new Error();
        const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
        const nextCalendar = documentFragment.getElementById('attendance-calendar');
        if (request.signal.aborted) return;
        if (!nextCalendar) throw new Error();
        const focusLink = document.activeElement === link;
        const direction = link.getAttribute('aria-label');
        calendar.replaceWith(nextCalendar);
        history.replaceState(history.state, '', monthUrl);
        if (focusLink) nextCalendar.querySelector(`[data-attendance-month][aria-label="${direction}"]`)?.focus({preventScroll: true});
    } catch {
        if (!request.signal.aborted) {
            status.textContent = 'Ay yüklenemedi. Tekrar deneyin.';
            status.hidden = false;
        }
    } finally {
        if (pendingMonth === request) {
            calendar.removeAttribute('aria-busy');
            pendingMonth = null;
        }
    }
});
