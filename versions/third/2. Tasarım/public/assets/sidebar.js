const compactSidebar = window.matchMedia('(max-width: 1079px)');
let openPane = null;

function closePane(returnFocus = false) {
    if (!openPane) return;
    const { panel, button } = openPane;
    panel.classList.remove('sidebar-open');
    button.setAttribute('aria-expanded', 'false');
    openPane = null;
    if (returnFocus) button.focus();
}

for (const button of document.querySelectorAll('.sidebar-toggle')) {
    const panel = document.getElementById(button.getAttribute('aria-controls'));
    if (!panel) continue;

    document.body.classList.add('has-sidebar-toggle');
    button.hidden = false;
    const closeButton = panel.querySelector('.sidebar-close');
    if (closeButton) {
        closeButton.hidden = false;
        closeButton.addEventListener('click', () => closePane(true));
    }
    button.addEventListener('click', () => {
        if (openPane?.panel === panel) {
            closePane(true);
            return;
        }
        closePane();
        openPane = { panel, button };
        panel.classList.add('sidebar-open');
        button.setAttribute('aria-expanded', 'true');
        closeButton?.focus();
    });
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closePane(true);
});
document.addEventListener('click', (event) => {
    if (openPane && !openPane.panel.contains(event.target) && !openPane.button.contains(event.target)) {
        closePane();
    }
});
compactSidebar.addEventListener('change', () => closePane());

const navigationSettings = document.querySelector('.navigation-settings');
const settingsButton = document.querySelector('[data-open-navigation-settings]');
if (navigationSettings && settingsButton && typeof navigationSettings.showModal === 'function') {
    settingsButton.hidden = false;
    settingsButton.addEventListener('click', () => {
        navigationSettings.querySelector('form').reset();
        navigationSettings.showModal();
    });
    for (const button of navigationSettings.querySelectorAll('[data-close-navigation-settings]')) {
        button.addEventListener('click', () => navigationSettings.close());
    }
}

const schoolExplorer = document.getElementById('school-explorer');
const { navigationScope, rememberBranches } = document.body.dataset;
if (navigationScope) {
    const storageKey = 'sts-design2-school-branches';
    try {
        if (rememberBranches !== '1') {
            sessionStorage.removeItem(storageKey);
        } else if (schoolExplorer) {
            const saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
            const branches = new Set(saved?.scope === navigationScope && Array.isArray(saved.branches) ? saved.branches : []);
            for (const branch of schoolExplorer.querySelectorAll('details[data-branch]')) {
                const key = branch.dataset.branch;
                if (branches.has(key)) branch.open = true;
                branch.addEventListener('toggle', () => {
                    if (branch.open) branches.add(key);
                    else branches.delete(key);

                    try {
                        sessionStorage.setItem(storageKey, JSON.stringify({ scope: navigationScope, branches: [...branches] }));
                    } catch {
                        // Navigation remains usable if browser storage is disabled.
                    }
                });
            }
        }
    } catch {
        // The current path still opens its parent branches without browser storage.
    }
}
