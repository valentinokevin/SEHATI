export const contextChanged = 'sehati-context-changed';

export function clearScreeningContext(win = window) {
    win.sehatiClearSessionStorage?.();
    win.dispatchEvent(new Event(contextChanged));
}

export function installContextTransitions(win, doc) {
    doc.addEventListener('click', event => {
        if (event.target.closest?.('[data-leave-screening]')) clearScreeningContext(win);
    });
    doc.addEventListener('submit', event => {
        if (event.target.matches?.('[data-screening-logout]')) clearScreeningContext(win);
    });
}
