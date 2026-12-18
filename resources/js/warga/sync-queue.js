import { contextChanged } from './context.js';

const database = 'sehati-synthetic-sync-v1';
const maxEvents = 12;
const maxAttempts = 4;
const uuid = /^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i;
const timestamp = /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.0{1,6})?(?:Z|[+-]\d{2}:\d{2})$/;
const parameters = new Map([
    ['systolic', 'mmHg'], ['diastolic', 'mmHg'], ['pulse', 'bpm'], ['spo2', '%'],
    ['temperature', '°C'], ['weight', 'kg'], ['height', 'cm'],
]);

// A flat, unique-member object lets the queue preserve the exact sensor input
// without storing duplicate keys, nested data or JSON number coercions.
function flatEvent(input) {
    const raw = input.trim();
    const member = /\s*("(?:[^"\\]|\\.)*")\s*:\s*("(?:[^"\\]|\\.)*"|null|-?\d+(?:\.\d+)?)\s*([,}])/y;
    const fields = new Set();
    if (!raw.startsWith('{') || raw.length > 4096) throw new Error('Format event sintetis tidak valid.');
    member.lastIndex = 1;
    let match;
    do {
        match = member.exec(raw);
        if (!match) throw new Error('Format event sintetis tidak valid.');
        const key = JSON.parse(match[1]);
        if (fields.has(key)) throw new Error('Kolom event berulang.');
        if (key === 'value' && match[2] !== 'null' && !/^-?\d{1,8}(?:\.\d{1,4}0*)?$/.test(match[2])) {
            throw new Error('Presisi nilai event tidak valid.');
        }
        fields.add(key);
    } while (match[3] === ',');
    if (member.lastIndex !== raw.length) throw new Error('Format event sintetis tidak valid.');
    return {raw, payload: JSON.parse(raw)};
}

export function queueEvent(input, visit) {
    const {raw, payload: p} = flatEvent(input);
    const keys = ['event_id', 'visit_id', 'device_id', 'parameter', 'unit', 'value', 'quality', 'measured_at',
        'kiosk_id', 'acquisition_id', 'retry_attempt_id', 'error_code'];
    if (!p || typeof p !== 'object' || Array.isArray(p) || Object.keys(p).some(key => !keys.includes(key))
        || p.visit_id !== visit || !uuid.test(p.event_id) || !Number.isSafeInteger(p.device_id) || p.device_id <= 0
        || !timestamp.test(p.measured_at) || !parameters.has(p.parameter) || parameters.get(p.parameter) !== p.unit
        || ['acquisition_id', 'retry_attempt_id'].some(key => key in p && !uuid.test(p[key]))
        || ('kiosk_id' in p && (!Number.isSafeInteger(p.kiosk_id) || p.kiosk_id <= 0))) {
        throw new Error('Format event sintetis tidak valid.');
    }
    const errors = ['DEVICE_ERROR', 'POOR_SIGNAL', 'CAPTURE_FAILED', 'INVALID_READING'];
    const valid = p.quality === 'VALID' && Number.isFinite(p.value) && !('error_code' in p);
    const failed = p.quality === 'RETRY_REQUIRED' && p.value === null && errors.includes(p.error_code);
    if ((!valid && !failed) || Math.abs(p.value) >= 100000000) throw new Error('Nilai atau kualitas tidak valid.');
    // Keep the original immutable payload and UUID for every retry.
    const body = JSON.stringify({event_id: p.event_id, visit_id: p.visit_id, device_id: p.device_id,
        version: 'v1', original_at: p.measured_at});
    return {id: p.event_id.toLowerCase(), body: body.slice(0, -1) + ',"payload":' + raw + '}'};
}

export function deliveryState(status, ack, id) {
    if (status === 200 && ack?.data?.event_id === id && ack.data.status === 'SYNCED'
        && typeof ack.data.original_at === 'string' && typeof ack.data.received_at === 'string') return 'ack';
    if ([400, 401, 403, 404, 409, 413, 415, 422].includes(status)) return 'rejected';
    return 'unknown';
}

function open() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(database, 1);
        request.onupgradeneeded = () => request.result.createObjectStore('queue');
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
        request.onblocked = reject;
    });
}

async function update(change, signal, invalidate = false) {
    const db = await open();
    try {
        signal?.throwIfAborted();
        return await new Promise((resolve, reject) => {
            const tx = db.transaction('queue', 'readwrite');
            const abort = () => {
                try { tx.abort(); } catch (error) {
                    if (error.name !== 'InvalidStateError') throw error;
                }
            };
            signal?.addEventListener('abort', abort, {once: true});
            const store = tx.objectStore('queue');
            const request = store.get('current');
            const barrier = store.get('barrier');
            let result;
            let error;
            barrier.onsuccess = () => {
                try {
                    signal?.throwIfAborted();
                    const current = request.result;
                    const next = change(current, barrier.result);
                    if (invalidate) store.put(crypto.randomUUID(), 'barrier');
                    if (next !== current) {
                        if (next) store.put(next, 'current');
                        else store.delete('current');
                    }
                    result = next;
                } catch (failure) {
                    error = failure;
                    tx.abort();
                }
            };
            tx.oncomplete = () => {
                signal?.removeEventListener('abort', abort);
                resolve(result);
            };
            tx.onabort = () => {
                signal?.removeEventListener('abort', abort);
                reject(error ?? signal?.reason ?? tx.error);
            };
        });
    } finally {
        db.close();
    }
}

const encode = value => new TextEncoder().encode(value);
const hex = bytes => Array.from(new Uint8Array(bytes), byte => byte.toString(16).padStart(2, '0')).join('');

function queueVersion(row) {
    return row?.lease ?? row?.owner ?? null;
}

export function acquireQueue(current, barrier, expected, owner, scope, expires, lease, now) {
    if (queueVersion(current) !== expected.lease || barrier !== expected.barrier || expires <= now) {
        throw new Error('Antrean tidak lagi milik sesi ini.');
    }
    if (current?.owner === owner && current.scope === scope && current.expires > now) return current;
    return {owner, scope, expires, lease, events: []};
}

export function revokeQueue(current, scope, lease, tombstone) {
    if (!scope || (current && current.scope !== scope) || (lease && current?.lease !== lease)) return current;
    return current?.owner || !current ? {scope, lease: tombstone} : current;
}

async function ownedQueue(owner, scopeId, expires, expected, signal) {
    const id = hex(await crypto.subtle.digest('SHA-256', encode(owner)));
    const keyBytes = Uint8Array.from(owner.match(/../g), byte => Number.parseInt(byte, 16));
    const key = await crypto.subtle.importKey('raw', keyBytes, 'AES-GCM', false, ['encrypt', 'decrypt']);
    let discarded = false, replacedScope;
    const active = await update((current, barrier) => {
        const next = acquireQueue(current, barrier, expected, id, scopeId, expires, crypto.randomUUID(), Date.now());
        discarded = next !== current && Boolean(current?.events?.length);
        if (next !== current && current?.scope !== scopeId) replacedScope = current?.scope;
        return next;
    }, signal);
    if (replacedScope && globalThis.BroadcastChannel) {
        const channel = new BroadcastChannel(database);
        channel.postMessage(replacedScope);
        channel.close();
    }
    const scope = change => update(current => {
        if (current?.lease !== active.lease || current.owner !== id || current.expires <= Date.now()) {
            throw new Error('Antrean tidak lagi milik sesi ini.');
        }
        return change(current);
    }, signal);

    return {
        discarded,
        list: async () => (await scope(current => current)).events,
        save: async event => {
            const iv = crypto.getRandomValues(new Uint8Array(12));
            const cipher = await crypto.subtle.encrypt({name: 'AES-GCM', iv, additionalData: encode(event.id)}, key, encode(event.body));
            await scope(current => {
                if (current.events.length >= maxEvents || current.events.some(row => row.id === event.id)) {
                    throw new Error('Antrean penuh atau UUID sudah tersimpan.');
                }
                return {...current, events: [...current.events, {id: event.id, iv, cipher, attempts: 0, state: 'pending', next: 0}]};
            });
        },
        claim: async () => {
            let claimed;
            await scope(current => {
                const now = Date.now();
                const row = current.events.find(event => !['sending', 'rejected'].includes(event.state)
                    && event.attempts < maxAttempts && event.next <= now)
                    ?? current.events.find(event => event.state === 'sending' && event.next <= now && event.attempts < maxAttempts);
                if (!row) return current;
                claimed = {...row, attempts: row.attempts + 1, state: 'sending', next: now + 20000};
                return {...current, events: current.events.map(event => event === row ? claimed : event)};
            });
            if (!claimed) return null;
            const plain = await crypto.subtle.decrypt({name: 'AES-GCM', iv: claimed.iv, additionalData: encode(claimed.id)}, key, claimed.cipher);
            return {...claimed, body: new TextDecoder().decode(plain)};
        },
        settle: (row, state) => scope(current => ({...current, events: current.events.flatMap(event => {
            if (event.id !== row.id || event.attempts !== row.attempts) return [event];
            if (state === 'ack') return [];
            return [{...event, state, next: Date.now() + 1000 * 2 ** row.attempts}];
        })})),
        clear: () => update(current => revokeQueue(current, scopeId, active.lease, crypto.randomUUID())),
    };
}

export function installQueueCleanup(win, doc) {
    if (!win.indexedDB || !win.crypto?.randomUUID) return;
    const scope = doc.documentElement.dataset.syncScope;
    const channel = win.BroadcastChannel ? new win.BroadcastChannel(database) : null;
    const notify = () => win.dispatchEvent(new CustomEvent('sehati-sync-discard', {detail: scope}));
    const purge = () => {
        if (!scope) return Promise.resolve();
        notify();
        channel?.postMessage(scope);
        return update(current => revokeQueue(current, scope, null, crypto.randomUUID()), undefined, true);
    };
    channel?.addEventListener('message', event => {
        if (scope && event.data === scope) notify();
    });
    win.addEventListener(contextChanged, () => purge().catch(() => {}));
    doc.addEventListener('submit', event => {
        if (!scope || !(event.target instanceof HTMLFormElement) || !/\/logout$/.test(new URL(event.target.action).pathname)
            || event.target.dataset.queueCleared) return;
        event.preventDefault();
        purge().catch(() => {}).finally(() => {
            event.target.dataset.queueCleared = 'true';
            event.target.requestSubmit(event.submitter);
        });
    }, true);
    update(current => current?.owner && current.expires <= Date.now()
        ? {scope: current.scope, lease: crypto.randomUUID()} : current).catch(() => {});
}

export function installSyncStatus(root, win = window) {
    const field = name => root.querySelector('[data-sync-' + name + ']');
    const message = text => field('message').textContent = text;
    const controls = field('controls');
    const scope = root.ownerDocument.documentElement.dataset.syncScope;
    let visit = root.dataset.visit;
    let queue, owner, expiry, timeout, generation = 0, controller = new AbortController();
    let sending = false, starting = false, stopped = false;
    const labels = {pending: 'Tersimpan lokal · menunggu pengiriman', sending: 'Sedang dikirim',
        unknown: 'Hasil pengiriman belum diketahui', rejected: 'Ditolak · tidak dikirim ulang'};
    const render = (name, rows) => field(name).replaceChildren(...rows.map(text => {
        const li = root.ownerDocument.createElement('li');
        li.textContent = text;
        return li;
    }));
    const refreshQueue = async rev => {
        const rows = await queue.list();
        if (rev === generation) render('queue', rows.map(row => row.id + ' · ' + labels[row.state]
            + (row.attempts >= maxAttempts && row.state !== 'rejected' ? ' · Batas percobaan tercapai' : '')));
    };
    const stop = () => {
        stopped = true;
        generation++;
        controller.abort();
        controller = new AbortController();
        field('token').value = '';
        field('event').value = '';
        controls.hidden = true;
        render('queue', []);
        render('server', []);
        field('more').hidden = true;
        field('receipt-result').textContent = '';
        field('receipt-id').value = '';
    };
    const invalidate = async rev => {
        if (rev !== generation) return;
        stop();
        owner = null;
        message('Sesi atau kunjungan berubah. Antrean ditutup tanpa konfirmasi pengiriman.');
        await queue?.clear();
    };
    const json = async url => {
        const response = await win.fetch(url, {headers: {Accept: 'application/json'}, cache: 'no-store',
            credentials: 'same-origin', redirect: 'error', signal: controller.signal});
        if ([401, 403, 404, 419].includes(response.status)) {
            const error = await response.json().catch(() => null);
            return {denied: true, reauth: error?.code === 'REAUTH_REQUIRED'};
        }
        if (!response.ok) throw new Error('Status belum dapat diperiksa.');
        return (await response.json()).data;
    };
    const statusUrl = () => root.dataset.statusBase + '/' + encodeURIComponent(visit) + '/sync';
    const status = async (rev, expected) => {
        const startedAt = Date.now();
        const page = new URLSearchParams(win.location.search).get('page');
        const data = await json(statusUrl()
            + (page ? '?page=' + encodeURIComponent(page) : ''));
        if (rev !== generation) return false;
        if (data?.visit_id !== visit || (owner && data.queue_owner?.key !== owner)) {
            const clearing = invalidate(rev);
            if (data?.reauth) field('reauth').hidden = false;
            await clearing;
            return false;
        }
        const events = data.events.data;
        render('server', events.map(row => row.id + ' · SEHATI ' + row.sync_status + ' · Mock RME ' + row.rme_status
            + ' · Waktu asli ' + row.original_at + ' · Diterima ' + row.received_at));
        const more = field('more');
        more.hidden = !data.events.next_page_url;
        if (!more.hidden) {
            const page = new URL(data.events.next_page_url).searchParams.get('page');
            more.href = '?visit=' + encodeURIComponent(visit) + '&page=' + encodeURIComponent(page);
        }
        if (!queue && scope && data.queue_owner?.scope === scope && expected !== undefined) {
            const {key, expires_in: seconds} = data.queue_owner;
            const expires = startedAt + seconds * 1000;
            const acquired = await ownedQueue(key, scope, expires, expected, controller.signal);
            if (rev !== generation) return false;
            queue = acquired;
            owner = key;
            expiry = expires;
            message(queue.discarded ? 'Antrean sesi sebelumnya dibuang tanpa konfirmasi pengiriman.' : 'Antrean milik sesi ini siap.');
            await refreshQueue(rev);
            if (rev !== generation) return false;
            controls.hidden = false;
            timeout = win.setTimeout(() => invalidate(rev).catch(() => {}), Math.max(0, expiry - Date.now()));
        } else if (queue) {
            try {
                await refreshQueue(rev);
            } catch {
                await invalidate(rev);
                return false;
            }
        } else {
            message('Antrean lokal membutuhkan sesi skrining aktif dan penyimpanan browser yang didukung.');
        }
        return rev === generation;
    };

    field('save').addEventListener('click', async () => {
        const rev = generation;
        try {
            if (!queue || controls.hidden || Date.now() >= expiry) return;
            const event = queueEvent(field('event').value, visit);
            await queue.save(event);
            if (rev !== generation) return;
            field('event').value = '';
            message('Tersimpan lokal setelah transaksi IndexedDB selesai.');
            await refreshQueue(rev);
        } catch (error) {
            if (rev === generation) message(error.message);
        }
    });
    field('discard').addEventListener('click', () => {
        win.clearTimeout(timeout);
        invalidate(generation).catch(() => message('Antrean lokal belum dapat dibuang.'));
    });
    field('send').addEventListener('click', async () => {
        if (sending || !queue || controls.hidden) return;
        if (!win.navigator.onLine) {
            field('token').value = '';
            message('Offline · menunggu pengiriman.');
            return;
        }
        const token = field('token').value.trim();
        field('token').value = '';
        if (!/^\d+\|[A-Za-z0-9]+$/.test(token)) {
            message('Masukkan token gateway yang sah.');
            return;
        }
        const rev = generation;
        sending = true;
        try {
            if (!await status(rev)) return;
            const row = await queue.claim();
            if (rev !== generation) return;
            if (!row) {
                message('Tidak ada event siap. Tunggu jeda atau periksa batas percobaan.');
                return;
            }
            await refreshQueue(rev);
            if (rev !== generation) return;
            let outcome = 'unknown';
            try {
                const response = await win.fetch(root.dataset.sendUrl, {method: 'POST', body: row.body,
                    cache: 'no-store', redirect: 'error', credentials: 'omit',
                    signal: AbortSignal.any([controller.signal, AbortSignal.timeout(12000)]),
                    headers: {Accept: 'application/json', 'Content-Type': 'application/json', Authorization: 'Bearer ' + token}});
                outcome = deliveryState(response.status, await response.json().catch(() => null), row.id);
            } catch {
                // The server can commit even if the response was lost.
            }
            if (rev !== generation) return;
            await queue.settle(row, outcome);
            if (rev !== generation) return;
            message(outcome === 'ack' ? 'Diterima dan dikonfirmasi SEHATI.' : labels[outcome]);
            await refreshQueue(rev);
            if (outcome === 'ack') await status(rev);
        } catch {
            if (rev === generation) message('Status belum dapat dipastikan. Periksa koneksi sebelum mencoba lagi.');
        } finally {
            sending = false;
        }
    });
    field('receipt-form').addEventListener('submit', async event => {
        event.preventDefault();
        const id = field('receipt-id').value.trim().toLowerCase();
        if (!uuid.test(visit) || !uuid.test(id)) return;
        const target = field('receipt-result');
        const rev = generation;
        const lookup = ++lookupGeneration;
        const current = () => rev === generation && lookup === lookupGeneration;
        target.textContent = 'Memeriksa konfirmasi server.';
        try {
            const data = await json(statusUrl() + '?event=' + encodeURIComponent(id));
            if (!current()) return;
            if (data?.denied) {
                field('reauth').hidden = !data.reauth;
                target.textContent = data.reauth ? 'Verifikasi kata sandi untuk membaca konfirmasi riwayat.'
                    : 'Konfirmasi tidak dapat diakses.';
                return;
            }
            const ack = data?.visit_id === visit && data.acknowledgement;
            target.textContent = deliveryState(200, {data: ack}, id) === 'ack'
                ? id + ' · SEHATI SYNCED · Waktu asli ' + ack.original_at + ' · Diterima ' + ack.received_at
                : 'Tidak ada konfirmasi SEHATI untuk UUID ini.';
        } catch {
            if (current()) target.textContent = 'Konfirmasi server belum dapat diperiksa.';
        }
    });

    let lookupGeneration = 0;
    const start = async () => {
        if (stopped || starting) return;
        starting = true;
        const rev = generation;
        try {
            let expected;
            if (!queue && scope && win.indexedDB && win.crypto?.subtle) {
                await update((row, barrier) => {
                    expected = {lease: queueVersion(row), barrier};
                    return row;
                }, controller.signal);
            }
            if (rev !== generation) return;
            if (!visit) {
                const context = await json(root.dataset.contextUrl);
                if (rev !== generation) return;
                visit = context?.visit_id;
            }
            if (visit && uuid.test(visit)) await status(rev, expected);
            else message('Tidak ada kunjungan aktif. Buka riwayat untuk melihat kunjungan terdahulu.');
        } catch {
            if (rev === generation) message('Status server belum dapat diperiksa.');
        } finally {
            starting = false;
        }
    };
    const discard = () => invalidate(generation).catch(() => {});
    win.addEventListener(contextChanged, discard);
    win.addEventListener('sehati-sync-discard', event => { if (event.detail === scope) discard(); });
    const heartbeat = win.setInterval(() => {
        if (owner && win.navigator.onLine && !sending) start();
    }, 15000);
    win.addEventListener('offline', () => message('Offline · data yang belum dikonfirmasi tetap menunggu.'));
    win.addEventListener('online', start);
    win.addEventListener('pagehide', () => { win.clearTimeout(timeout); win.clearInterval(heartbeat); stop(); });
    win.addEventListener('pageshow', event => { if (event.persisted) win.location.reload(); });
    start();
}
