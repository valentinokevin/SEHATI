import test from 'node:test';
import assert from 'node:assert/strict';
import {
    installSessionPageGuard
} from '../../resources/js/shared/session-page-guard.js';

function fixture(authenticated = true) {
    const classes = new Set();
    const listeners = new Map();
    let reloads = 0;

    const root = {
        hasAttribute: (name) =>
            authenticated &&
            name === 'data-sehati-session-page',

        classList: {
            add: (name) => classes.add(name),
            contains: (name) => classes.has(name),
        },
    };

    const win = {
        addEventListener: (name, callback) =>
            listeners.set(name, callback),

        location: {
            reload: () => { reloads += 1; },
        },
    };

    installSessionPageGuard(win, {
        documentElement: root,
    });

    return {
        classes,
        listeners,
        reloads: () => reloads,
        emit: (name, persisted = false) =>
            listeners.get(name)?.({ persisted }),
    };
}

const suspended = 'sehati-session-suspended';

test('guest pages remain unaffected', () => {
    const f = fixture(false);
    f.emit('pagehide', true);
    f.emit('pageshow', true);
    assert.equal(f.listeners.size, 0);
    assert.equal(f.classes.size, 0);
    assert.equal(f.reloads(), 0);
});

test('normal authenticated page load does not reload', () => {
    const f = fixture();
    f.emit('pageshow', false);
    assert.equal(f.classes.size, 0);
    assert.equal(f.reloads(), 0);
});

test('pagehide conceals authenticated content', () => {
    const f = fixture();
    f.emit('pagehide', true);
    assert.equal(f.classes.has(suspended), true);
    assert.equal(f.reloads(), 0);
});

test('persisted pageshow conceals and reloads', () => {
    const f = fixture();
    f.emit('pageshow', true);
    assert.equal(f.classes.has(suspended), true);
    assert.equal(f.reloads(), 1);
});

test('restored page remains concealed until reload', () => {
    const f = fixture();
    f.emit('pagehide', true);
    f.emit('pageshow', true);
    assert.equal(f.classes.has(suspended), true);
    assert.equal(f.reloads(), 1);
});

test('suspended page reloads even without persisted flag', () => {
    const f = fixture();
    f.emit('pagehide', false);
    f.emit('pageshow', false);
    assert.equal(f.classes.has(suspended), true);
    assert.equal(f.reloads(), 1);
});

test('duplicate restoration events reload only once', () => {
    const f = fixture();
    f.emit('pageshow', true);
    f.emit('pageshow', true);
    assert.equal(f.reloads(), 1);
});

test('new page after reload does not loop', () => {
    const f = fixture();
    f.emit('pageshow', false);
    assert.equal(f.reloads(), 0);
});
