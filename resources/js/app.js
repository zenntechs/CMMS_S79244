/*
 | Shipyard CMMS — shared frontend behaviour
 | Theme preference, collapsible desktop sidebar and mobile navigation drawer.
 | No framework dependency; compatible with the application Content Security Policy.
 */
(() => {
    const root = document.documentElement;
    const themeKey = 'cmms-theme';
    const sidebarKey = 'cmms-sidebar-collapsed';
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');

    const readPreference = (key) => {
        try {
            return window.localStorage.getItem(key);
        } catch {
            return null;
        }
    };

    const writePreference = (key, value) => {
        try {
            window.localStorage.setItem(key, value);
        } catch {
            // Storage can be unavailable in private browsing; the UI still works.
        }
    };

    const updateThemeControls = (theme) => {
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const isDark = theme === 'dark';
            button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            button.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
            button.setAttribute('title', isDark ? 'Switch to light theme' : 'Switch to dark theme');
        });
    };

    const applyTheme = (theme, persist) => {
        root.classList.toggle('dark', theme === 'dark');
        root.style.colorScheme = theme;
        updateThemeControls(theme);

        if (persist) {
            writePreference(themeKey, theme);
        }
    };

    // The inline head bootstrap has already applied the initial theme to avoid
    // a flash of the wrong colour scheme. Re-apply to sync control labels.
    applyTheme(readPreference(themeKey) || (systemTheme.matches ? 'dark' : 'light'), false);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const next = root.classList.contains('dark') ? 'light' : 'dark';
            applyTheme(next, true);
        });
    });

    systemTheme.addEventListener('change', (event) => {
        if (readPreference(themeKey) === null) {
            applyTheme(event.matches ? 'dark' : 'light', false);
        }
    });

    const shell = document.querySelector('[data-app-shell]');
    const sidebar = document.querySelector('[data-sidebar]');
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const mobileOpen = document.querySelector('[data-sidebar-open]');
    const mobileClose = document.querySelector('[data-sidebar-close]');
    const desktopToggle = document.querySelector('[data-sidebar-collapse]');
    const closeButton = sidebar?.querySelector('[data-sidebar-close]');
    let lastMobileTrigger = null;

    const updateDesktopToggle = (collapsed) => {
        if (!desktopToggle) {
            return;
        }

        desktopToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        desktopToggle.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        desktopToggle.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    };

    if (shell && desktopToggle) {
        const collapsed = readPreference(sidebarKey) === 'true';
        shell.dataset.collapsed = collapsed ? 'true' : 'false';
        updateDesktopToggle(collapsed);

        desktopToggle.addEventListener('click', () => {
            const next = shell.dataset.collapsed !== 'true';
            shell.dataset.collapsed = next ? 'true' : 'false';
            writePreference(sidebarKey, next ? 'true' : 'false');
            updateDesktopToggle(next);
        });
    }

    const isMobile = () => window.matchMedia('(max-width: 1023px)').matches;

    const setDrawer = (open, trigger = null) => {
        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.toggle('is-open', open);
        overlay.hidden = !open;
        document.body.classList.toggle('overflow-hidden', open);

        if (mobileOpen) {
            mobileOpen.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        if (open) {
            lastMobileTrigger = trigger instanceof HTMLElement ? trigger : null;
            closeButton?.focus();
        } else if (lastMobileTrigger && document.contains(lastMobileTrigger)) {
            lastMobileTrigger.focus();
        }
    };

    mobileOpen?.addEventListener('click', (event) => {
        setDrawer(true, event.currentTarget);
    });

    mobileClose?.addEventListener('click', () => setDrawer(false));
    overlay?.addEventListener('click', () => setDrawer(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar?.classList.contains('is-open')) {
            setDrawer(false);
        }
    });

    // A resized desktop viewport must not retain a locked mobile drawer.
    window.addEventListener('resize', () => {
        if (!isMobile() && sidebar?.classList.contains('is-open')) {
            setDrawer(false);
        }
    });

    sidebar?.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) {
                setDrawer(false);
            }
        });
    });
})();
