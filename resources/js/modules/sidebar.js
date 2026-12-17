const sidebarPreference = 'sia.sidebar.expanded';

function savedDesktopPreference() {
    try {
        return window.localStorage.getItem(sidebarPreference) !== 'false';
    } catch {
        return true;
    }
}

export function initializeSidebar() {
    const workspace = document.querySelector('[data-sidebar-workspace]');
    const sidebar = workspace?.querySelector('[data-sidebar]');
    const closeButton = sidebar?.querySelector('[data-sidebar-close]');
    const backdrop = workspace?.querySelector('[data-sidebar-backdrop]');
    const toggle = document.querySelector('[data-sidebar-toggle]');
    if (!workspace || !sidebar || !closeButton || !backdrop || !toggle) return;

    const desktop = window.matchMedia('(min-width: 64rem)');
    const background = document.querySelectorAll('[data-sidebar-background]');
    let desktopExpanded = savedDesktopPreference();
    let drawerOpen = false;

    function render() {
        const expanded = desktop.matches ? desktopExpanded : drawerOpen;
        workspace.dataset.desktopExpanded = String(desktopExpanded);
        workspace.dataset.drawerOpen = String(drawerOpen);
        toggle.dataset.expanded = String(expanded);
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', expanded ? 'Sembunyikan navigasi' : 'Tampilkan navigasi');
        sidebar.inert = !expanded;
        backdrop.hidden = !drawerOpen;
        document.body.classList.toggle('overflow-hidden', drawerOpen);

        for (const element of background) element.inert = drawerOpen;

        if (drawerOpen) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
        }
    }

    function setDrawer(open) {
        drawerOpen = open;
        render();
        (open ? closeButton : toggle).focus();
    }

    toggle.addEventListener('click', () => {
        if (!desktop.matches) {
            setDrawer(!drawerOpen);
            return;
        }

        desktopExpanded = !desktopExpanded;
        render();
        try {
            window.localStorage.setItem(sidebarPreference, String(desktopExpanded));
        } catch {}
    });

    closeButton.addEventListener('click', () => setDrawer(false));
    backdrop.addEventListener('click', () => setDrawer(false));

    desktop.addEventListener('change', () => {
        const previousFocus = document.activeElement;
        const focusWasInSidebar = sidebar.contains(previousFocus);
        drawerOpen = false;
        render();
        if (focusWasInSidebar && (!desktop.matches || !desktopExpanded || previousFocus === closeButton)) {
            toggle.focus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (!drawerOpen) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            setDrawer(false);
        } else if (event.key === 'Tab') {
            const focusable = sidebar.querySelectorAll('button:not([disabled]), a[href]');
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            const edge = event.shiftKey ? first : last;
            if (document.activeElement === edge || !sidebar.contains(document.activeElement)) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            }
        }
    });

    render();
}
