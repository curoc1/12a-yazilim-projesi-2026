const cooldown = document.querySelector('[data-mail-cooldown]');

if (cooldown) {
    const clock = cooldown.querySelector('[data-mail-cooldown-clock]');
    const deadline = Date.now() + Number(cooldown.dataset.mailCooldown) * 1000;

    function tick() {
        const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        if (remaining === 0) {
            cooldown.remove();
            return;
        }
        clock.textContent = Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0');
        window.setTimeout(tick, 1000);
    }

    tick();
}
