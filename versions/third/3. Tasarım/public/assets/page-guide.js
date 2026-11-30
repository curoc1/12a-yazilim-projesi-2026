for (const button of document.querySelectorAll('.page-guide__button')) {
    const panel = document.getElementById(button.getAttribute('popovertarget'));
    if (!panel?.showPopover) continue;

    let pinned = false;
    let closeTimer;

    function positionPanel() {
        if (!panel.matches(':popover-open')) return;
        const anchor = button.getBoundingClientRect();
        const width = panel.offsetWidth;
        const height = panel.offsetHeight;
        const margin = 12;
        const x = Math.max(margin, Math.min(anchor.left, window.innerWidth - width - margin));
        const y = anchor.bottom + height + margin <= window.innerHeight
            ? anchor.bottom
            : Math.max(margin, anchor.top - height);
        panel.style.setProperty('--guide-x', `${x}px`);
        panel.style.setProperty('--guide-y', `${y}px`);
        panel.classList.add('is-positioned');
    }

    button.addEventListener('pointerenter', event => {
        if (event.pointerType !== 'mouse') return;
        clearTimeout(closeTimer);
        if (!panel.matches(':popover-open')) panel.showPopover();
        positionPanel();
    });
    function scheduleClose(event) {
        if (event.pointerType !== 'mouse' || pinned) return;
        closeTimer = setTimeout(() => {
            if (!pinned && panel.matches(':popover-open')) panel.hidePopover();
        }, 180);
    }
    button.addEventListener('pointerleave', scheduleClose);
    panel.addEventListener('pointerleave', scheduleClose);
    panel.addEventListener('pointerenter', () => clearTimeout(closeTimer));

    button.addEventListener('click', event => {
        clearTimeout(closeTimer);
        if (!pinned && panel.matches(':popover-open')) event.preventDefault();
        pinned = !pinned;
    });
    panel.addEventListener('toggle', event => {
        if (event.newState === 'open') {
            positionPanel();
        } else {
            clearTimeout(closeTimer);
            pinned = false;
        }
    });
    window.addEventListener('resize', positionPanel);
    window.addEventListener('scroll', positionPanel, {passive: true});
}
