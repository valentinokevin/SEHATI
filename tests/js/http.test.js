import test from 'node:test';
import assert from 'node:assert/strict';
import { apiFetch } from '../../resources/js/shared/http.js';

const origin = 'https://sehati.example.test';
const endpoint = '/api/v1/identity/verifications';
const csrf = 'SYNTHETIC_CSRF_TOKEN';
const json = (body, status = 200, type = 'application/json') => new Response(
    JSON.stringify(body), { status, headers: { 'Content-Type': type } }
);

function fixture(t, responder = () => json({ data: { simulated: true } }), token = csrf) {
    const descriptors = ['window', 'document'].map(key => [key, Object.getOwnPropertyDescriptor(globalThis, key)]);
    Object.defineProperty(globalThis, 'window', { configurable: true, value: { location: { origin } } });
    Object.defineProperty(globalThis, 'document', { configurable: true, value: {
        querySelector: selector => {
            assert.equal(selector, 'meta[name="csrf-token"]');
            return token === null ? null : { content: token };
        },
    } });
    const calls = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        calls.push({ url, options });
        return responder(url, options);
    });
    t.after(() => {
        for (const [key, descriptor] of descriptors) {
            if (descriptor) Object.defineProperty(globalThis, key, descriptor);
            else delete globalThis[key];
        }
    });
    return calls;
}

test('canonical API path and encoded query are accepted', async t => {
    const calls = fixture(t);
    const path = '/api/v1/visits/550e8400-e29b-41d4-a716-446655440000?search=demo%20name';
    assert.deepEqual(await apiFetch(path), { data: { simulated: true } });
    assert.equal(calls[0].url, origin + path);
});

test('non-API, absolute and protocol-relative URLs are rejected', async t => {
    const calls = fixture(t);
    for (const path of ['/login', '/api/v2/slots', '/api/v1', '/api/v1/', origin + endpoint,
        'https://outside.example.test/api/v1/slots', '//outside.example.test/api/v1/slots', null, 123]) {
        await assert.rejects(apiFetch(path), { code: 'INVALID_API_PATH' });
    }
    assert.equal(calls.length, 0);
});

test('traversal, encoded separators, and ambiguous path segments are rejected', async t => {
    const calls = fixture(t);
    for (const path of ['/api/v1/../login', '/api/v1/./slots', '/api/v1/%2e%2e/login',
        '/api/v1/%252e%252e/login', '/api/v1/a%2fb', '/api/v1/a%5cb', '/api/v1/a\\b',
        '/api/v1//slots', '/api/v1/slots/', '/api/v1/slots#x', '/api/v1/slots\n', '/api/v1/a;b']) {
        await assert.rejects(apiFetch(path), { code: 'INVALID_API_PATH' });
    }
    assert.equal(calls.length, 0);
});

test('secure GET request options are fixed', async t => {
    const calls = fixture(t);
    await apiFetch('/api/v1/slots');
    assert.deepEqual(calls[0].options, {
        method: 'GET', mode: 'same-origin', credentials: 'same-origin', redirect: 'error',
        cache: 'no-store', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
    });
});

test('POST uses JSON body, CSRF and supplied abort signal', async t => {
    const calls = fixture(t);
    const signal = new AbortController().signal;
    const body = { case_key: 'P01_OK', confirmed: true };
    await apiFetch(endpoint, { method: 'post', body, signal });
    assert.equal(calls[0].options.method, 'POST');
    assert.equal(calls[0].options.body, JSON.stringify(body));
    assert.equal(calls[0].options.headers['X-CSRF-TOKEN'], csrf);
    assert.equal(calls[0].options.signal, signal);
});

test('caller cannot override protected request options or inject headers', async t => {
    const calls = fixture(t);
    for (const options of [{ mode: 'cors' }, { credentials: 'include' }, { redirect: 'follow' },
        { headers: { Authorization: 'Bearer SYNTHETIC_TOKEN' } }, { cache: 'force-cache' }, { keepalive: true }]) {
        await assert.rejects(apiFetch(endpoint, options), { code: 'INVALID_API_OPTIONS' });
    }
    assert.equal(calls.length, 0);
});

test('invalid methods and GET body are rejected before fetch', async t => {
    const calls = fixture(t);
    for (const options of [{ method: 'TRACE' }, { method: null }, { body: {} }, null, []]) {
        await assert.rejects(apiFetch(endpoint, options), { code: 'INVALID_API_OPTIONS' });
    }
    assert.equal(calls.length, 0);
});

test('missing CSRF blocks mutations but allows reads', async t => {
    const calls = fixture(t, undefined, null);
    await assert.rejects(apiFetch(endpoint, { method: 'POST', body: {} }), { code: 'CSRF_TOKEN_MISSING' });
    assert.equal(calls.length, 0);
    await apiFetch('/api/v1/slots');
    assert.equal(calls.length, 1);
});

test('non-serializable request body is rejected', async t => {
    const calls = fixture(t);
    const body = {}; body.self = body;
    await assert.rejects(apiFetch(endpoint, { method: 'POST', body }), { code: 'INVALID_API_OPTIONS' });
    assert.equal(calls.length, 0);
});

test('JSON media type with charset and vendor JSON are accepted', async t => {
    const types = ['application/json; charset=utf-8', 'application/vnd.sehati+json'];
    fixture(t, () => json({ data: 1 }, 200, types.shift()));
    assert.deepEqual(await apiFetch(endpoint), { data: 1 });
    assert.deepEqual(await apiFetch(endpoint), { data: 1 });
});

test('HTML 200 and mislabeled JSON 200 are rejected', async t => {
    const bodies = ['<html>Login</html>', '{"data":true}'];
    fixture(t, () => new Response(bodies.shift(), { headers: { 'Content-Type': 'text/html' } }));
    for (let i = 0; i < 2; i++) await assert.rejects(apiFetch(endpoint), { code: 'INVALID_API_RESPONSE', status: 200 });
});

test('malformed JSON is rejected', async t => {
    fixture(t, () => new Response('{broken', { headers: { 'Content-Type': 'application/json' } }));
    await assert.rejects(apiFetch(endpoint), { code: 'INVALID_API_RESPONSE', status: 200 });
});

test('null, array, scalar and empty responses are rejected', async t => {
    const responses = [json(null), json([]), json('ok'), json(1), json(true), new Response(null, { status: 204 })];
    fixture(t, () => responses.shift());
    for (const status of [200, 200, 200, 200, 200, 204]) {
        await assert.rejects(apiFetch(endpoint), { code: 'INVALID_API_RESPONSE', status });
    }
});

test('session expiry preserves status and backend code', async t => {
    const payload = { message: 'Sesi berakhir.', code: 'SESSION_EXPIRED' };
    fixture(t, () => json(payload, 401));
    await assert.rejects(apiFetch(endpoint), { code: 'HTTP_ERROR', status: 401, data: payload, message: payload.message });
});

test('HTTP errors preserve status and JSON data including 501', async t => {
    const statuses = [403, 404, 409, 419, 422, 429, 500, 501, 503];
    let status;
    const payload = { message: 'Synthetic failure', errors: { field: ['Invalid'] }, implemented: false, simulated: true };
    fixture(t, () => json(payload, status));
    for (status of statuses) await assert.rejects(apiFetch(endpoint), { code: 'HTTP_ERROR', status, data: payload });
});

test('non-JSON and malformed JSON errors preserve HTTP status', async t => {
    const responses = [new Response('<html>error</html>', { status: 502, headers: { 'Content-Type': 'text/html' } }),
        new Response('{broken', { status: 422, headers: { 'Content-Type': 'application/json' } })];
    fixture(t, () => responses.shift());
    for (const status of [502, 422]) {
        await assert.rejects(apiFetch(endpoint), { code: 'HTTP_ERROR', status, data: { message: 'Respons server tidak valid.' } });
    }
});

test('HTTP error without valid message gets status fallback', async t => {
    fixture(t, () => json({ message: ['invalid'] }, 403));
    await assert.rejects(apiFetch(endpoint), { code: 'HTTP_ERROR', status: 403, message: 'HTTP 403' });
});

test('redirect responses are rejected defensively', async t => {
    const responses = [Response.redirect(origin + '/login', 302), { redirected: true, status: 200 }, { type: 'opaqueredirect', status: 0 }];
    fixture(t, () => responses.shift());
    for (const status of [302, 200, 0]) await assert.rejects(apiFetch(endpoint), { code: 'UNEXPECTED_REDIRECT', status });
});

test('fetch failure including blocked redirects is rejected without raw error details', async t => {
    fixture(t, () => { throw new TypeError('SYNTHETIC_NETWORK_DETAIL'); });
    await assert.rejects(apiFetch(endpoint), { code: 'NETWORK_ERROR', message: 'Permintaan API gagal.' });
});

test('abort error remains distinguishable', async t => {
    const abort = new DOMException('Aborted', 'AbortError');
    let calls = 0;
    fixture(t, () => {
        if (++calls === 1) throw abort;
        return { ok: true, status: 200, headers: new Headers({'Content-Type': 'application/json'}),
            json: async () => { throw abort; } };
    });
    await assert.rejects(apiFetch(endpoint), error => error === abort);
    await assert.rejects(apiFetch(endpoint), error => error === abort);
});
