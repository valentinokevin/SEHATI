/**
 * Protect authenticated pages restored from browser history.
 * Server-side authentication remains authoritative.
 */
export function installSessionPageGuard(win, doc) {
    const root = doc.documentElement;

    if (!root.hasAttribute('data-sehati-session-page')) {
        return;
    }

    const suspended = 'sehati-session-suspended';
    let reloading = false;

    const hide = () => {
        root.classList.add(suspended);
    };

    win.addEventListener('pagehide', hide);

    win.addEventListener('pageshow', (event) => {
        if (
            !event.persisted &&
            !root.classList.contains(suspended)
        ) {
            return;
        }

        hide();

        if (reloading) {
            return;
        }

        reloading = true;
        win.location.reload();
    });
}
