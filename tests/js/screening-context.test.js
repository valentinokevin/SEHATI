import test from 'node:test';
import assert from 'node:assert/strict';
import { contextChanged, installContextTransitions } from '../../resources/js/warga/context.js';

test('rendered patient-switch link and logout submit both clear active screening context', () => {
    const win = new EventTarget();
    const doc = new EventTarget();
    let storageClears = 0;
    let contextClears = 0;
    win.sehatiClearSessionStorage = () => storageClears++;
    win.addEventListener(contextChanged, () => contextClears++);
    installContextTransitions(win, doc);
    const action = (type, target) => {
        const event = new Event(type);
        Object.defineProperty(event, 'target', { value: target });
        doc.dispatchEvent(event);
    };
    action('click', { closest: selector => selector === '[data-leave-screening]' });
    action('submit', { matches: selector => selector === '[data-screening-logout]' });
    action('click', { closest: () => null });
    action('submit', { matches: () => false });
    assert.equal(storageClears, 2);
    assert.equal(contextClears, 2);
});
