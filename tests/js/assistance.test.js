import assert from 'node:assert/strict';
import test from 'node:test';
import { installAssistance } from '../../resources/js/warga/assistance.js';

const tick = () => new Promise(resolve => setImmediate(resolve));
function page(fetchApi) {
    const win = new EventTarget();
    Object.assign(win, {navigator: {onLine: true}, crypto: {randomUUID: (() => { let n = 0; return () => 'request-' + ++n; })()}, setTimeout, clearTimeout});
    const send = new EventTarget();
    const refresh = new EventTarget();
    const status = {dataset: {}};
    const nodes = {send, refresh, status, evidence: {}};
    installAssistance({querySelector: selector => nodes[selector.slice(17, -1)]}, fetchApi, win);
    const click = element => element.dispatchEvent(new Event('click'));
    return {win, send, refresh, status, click};
}

const context = {data: {visit_id: 'visit', context_id: 'session'}};

test('assistance stays unsent offline and retries uncertainty with the exact UUID', async () => {
    const posts = [];
    let fail = true;
    const view = page(async (url, options) => {
        if (url.endsWith('/context')) return context;
        if (url.endsWith('/ews')) return {};
        posts.push(options.body);
        if (options.body.action === 'STATUS') return {data: {exact: null, active: null}};
        if (fail) throw new TypeError('Interrupted');
        return {data: {status: 'REQUESTED'}};
    });
    await tick();
    view.win.navigator.onLine = false;
    view.click(view.send);
    assert.equal(view.status.dataset.state, 'NOT_SENT');
    assert.equal(posts.length, 1);
    view.win.navigator.onLine = true;
    view.click(view.send);
    view.click(view.send);
    await tick();
    assert.equal(view.status.dataset.state, 'UNKNOWN');
    assert.equal(posts.length, 2);
    view.win.dispatchEvent(new Event('online'));
    await tick();
    assert.deepEqual(posts[2], {action: 'STATUS', request_id: 'request-1'});
    assert.equal(view.status.dataset.state, 'UNKNOWN');
    fail = false;
    view.click(view.send);
    await tick();
    assert.deepEqual(posts[3], posts[1]);
    assert.equal(view.status.dataset.state, 'REQUESTED');
});

test('assistance discards a late response on context change', async () => {
    let release;
    const view = page(async (url, options) => {
        if (url.endsWith('/context')) return context;
        if (url.endsWith('/ews')) return {};
        if (options.body.action === 'STATUS') return {data: {exact: null, active: null}};
        return new Promise(resolve => { release = resolve; });
    });
    await tick();
    view.click(view.send);
    await tick();
    assert.equal(view.status.dataset.state, 'SENDING');
    view.win.dispatchEvent(new Event('sehati-context-changed'));
    release({data: {status: 'REQUESTED'}});
    await tick();
    assert.equal(view.status.dataset.state, 'LOCAL');
});

const resolved = {id: 'request-1', status: 'RESOLVED', resolved_at: 'resolved-time'};
const active = status => ({id: 'separate', status, requested_at: 'separate-time'});

for (const lifecycle of ['REQUESTED', 'ACKNOWLEDGED']) {
    test('resolved original remains visible beside separate ' + lifecycle, async () => {
        const creates = [];
        let other = active(lifecycle);
        const view = page(async (url, {body}) => {
            if (url.endsWith('/context')) return context;
            if (url.endsWith('/ews')) return {};
            if (body.action) return {data: {exact: body.request_id ? resolved : null, active: body.request_id ? other : null}};
            creates.push(body.request_id);
            return {data: resolved};
        });
        await tick();
        view.click(view.send);
        await tick();
        view.click(view.refresh);
        await tick();
        assert.equal(view.status.dataset.state, 'RESOLVED');
        assert.match(view.status.textContent, /resolved-time.*Permintaan lain:.*separate-time/);
        assert.equal(view.send.disabled, true);
        view.click(view.send);
        assert.deepEqual(creates, ['request-1']);
        other = null;
        view.click(view.refresh);
        await tick();
        assert.equal(view.send.disabled, false);
        view.click(view.send);
        await tick();
        assert.deepEqual(creates, ['request-1', 'request-2']);
    });
}

for (const outcome of ['separate', 'exact', 'miss', 'interrupted', 'cleared']) {
    test('assistance conflict recovery handles ' + outcome, async () => {
        const posts = [];
        let release;
        const view = page(async (url, {body}) => {
            if (url.endsWith('/context')) return context;
            if (url.endsWith('/ews')) return {};
            posts.push(body);
            if (!body.action) throw Object.assign(new Error(), {status: 409});
            if (!body.request_id) return {data: {exact: null, active: null}};
            if (outcome === 'interrupted') throw new TypeError('Interrupted');
            if (outcome === 'cleared') return new Promise(resolve => { release = resolve; });
            return {data: {
                exact: outcome === 'exact' ? {id: body.request_id, status: 'REQUESTED'} : null,
                active: outcome === 'separate' ? active('REQUESTED') : null,
            }};
        });
        await tick();
        view.click(view.send);
        await tick();
        assert.equal(posts.length, 3);
        assert.deepEqual(posts[2], {action: 'STATUS', request_id: 'request-1'});
        if (outcome === 'cleared') {
            view.win.dispatchEvent(new Event('sehati-context-changed'));
            release({data: {exact: resolved}});
            await tick();
            assert.equal(view.status.dataset.state, 'LOCAL');
        } else if (outcome === 'exact') {
            assert.equal(view.status.dataset.state, 'REQUESTED');
            assert.equal(view.send.disabled, true);
        } else {
            assert.equal(view.status.dataset.state, 'UNKNOWN');
            assert.equal(view.send.disabled, outcome === 'separate');
            if (outcome === 'separate') assert.match(view.status.textContent, /Permintaan lain/);
        }
    });
}

for (const state of ['REQUESTED', 'ACKNOWLEDGED', 'RESOLVED']) {
    test('offline refresh retains confirmed ' + state + ' and timestamp until context is cleared', async () => {
        const row = {id: 'request-1', status: state, requested_at: 'server-time'};
        let lookups = 0;
        const view = page(async (url, {body}) => {
            if (url.endsWith('/context')) return context;
            if (url.endsWith('/ews')) return {};
            if (body.action) {
                lookups++;
                return {data: {exact: body.request_id ? row : null, active: null}};
            }
            return {data: row};
        });
        await tick();
        view.click(view.send);
        await tick();
        view.win.navigator.onLine = false;
        view.click(view.refresh);
        assert.equal(view.status.dataset.state, state);
        assert.match(view.status.textContent, /server-time.*belum dapat diperbarui/);
        if (state === 'RESOLVED') {
            view.click(view.send);
            assert.match(view.status.textContent, /server-time.*Belum dikirim/);
        }
        view.win.navigator.onLine = true;
        view.win.dispatchEvent(new Event('online'));
        await tick();
        assert.equal(lookups, 2);
        assert.equal(view.status.dataset.state, state);
        view.win.dispatchEvent(new Event('sehati-context-changed'));
        assert.equal(view.status.dataset.state, 'LOCAL');
        assert.doesNotMatch(view.status.textContent, /server-time/);
    });
}
