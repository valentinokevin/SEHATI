import { apiFetch } from '../shared/http.js';
import { contextChanged } from './context.js';

const labels = {
    REQUESTED: 'Permintaan tercatat',
    ACKNOWLEDGED: 'Diterima oleh kader',
    RESOLVED: 'Bantuan ditangani',
};

export function installAssistance(root, fetchApi = apiFetch, win = window) {
    const send = root.querySelector('[data-assistance-send]');
    const status = root.querySelector('[data-assistance-status]');
    const evidence = root.querySelector('[data-assistance-evidence]');
    let context, id, controller, exact, active, generation = 0, busy = false, uncertain = false;
    let refreshOnReconnect = false;
    const blocked = () => Boolean(active || (exact && exact.status !== 'RESOLVED'));
    const show = (message, state) => {
        status.textContent = message;
        status.dataset.state = state;
    };
    const describe = row => {
        const stamp = row.resolved_at ?? row.acknowledged_at ?? row.requested_at;
        return labels[row.status] + (stamp ? ' · ' + stamp : '');
    };
    function render({offline = false, unsent = false, miss = false} = {}) {
        const lines = [];
        if (exact) lines.push(describe(exact));
        if (active) lines.push((id ? 'Permintaan lain: ' : '') + describe(active));
        if (uncertain) {
            lines.push(miss
                ? 'Hasil pengiriman belum diketahui. Anda dapat mencoba lagi dengan permintaan yang sama.'
                : 'Hasil pengiriman belum diketahui. Periksa status sebelum mencoba kembali.');
        }
        if (unsent || !lines.length) lines.push('Belum dikirim. Hubungi petugas kios langsung.');
        if (offline) lines.push('Status terakhir belum dapat diperbarui.');
        show(lines.join(' · '), uncertain ? 'UNKNOWN' : (exact?.status ?? active?.status ?? 'NOT_SENT'));
    }
    function clear() {
        generation++;
        controller?.abort();
        context = id = exact = active = undefined;
        busy = uncertain = refreshOnReconnect = false;
        root.setAttribute?.('aria-busy', 'false');
        send.disabled = false;
        evidence.textContent = 'Hasil pemeriksaan belum tersedia.';
        show('Minta bantuan langsung kepada petugas kios.', 'LOCAL');
    }
    async function run(submit) {
        if (busy || (submit && blocked())) return;
        if (!win.navigator.onLine) {
            render({offline: true, unsent: submit && !uncertain});
            return;
        }
        const current = generation;
        const request = new AbortController();
        controller = request;
        const {signal} = request;
        const timeout = win.setTimeout(() => request.abort(), 10000);
        busy = send.disabled = true;
        root.setAttribute?.('aria-busy', 'true');
        let attempted = false;
        try {
            const {data: next} = await fetchApi('/api/v1/screening/context', {signal});
            if (current !== generation) return;
            if (!next.visit_id || (context && (context.visit_id !== next.visit_id || context.context_id !== next.context_id))) {
                clear();
                return;
            }
            context = next;
            const path = `/api/v1/visits/${next.visit_id}/assistance`;
            if (submit) {
                if (exact?.status === 'RESOLVED' && !uncertain) id = undefined;
                id ??= win.crypto.randomUUID();
                attempted = true;
                show('Permintaan sedang dikirim…', 'SENDING');
                try {
                    const {data} = await fetchApi(path, {method: 'POST', body: {request_id: id, reason: 'REQUEST_KADER'}, signal});
                    if (current !== generation) return;
                    exact = data;
                    active = undefined;
                    uncertain = false;
                    render();
                    return;
                } catch (error) {
                    if (current !== generation) return;
                    if (error.status !== 409) throw error;
                    uncertain = true;
                }
            }
            const {data} = await fetchApi(path, {method: 'POST', body: {action: 'STATUS', ...(id ? {request_id: id} : {})}, signal});
            if (current !== generation) return;
            if (data.exact) {
                exact = data.exact;
                uncertain = false;
            }
            active = data.active ?? undefined;
            render({miss: !data.exact && !data.active});
            if (submit) return;
            const {data: result} = await fetchApi(`/api/v1/visits/${next.visit_id}/ews`, {signal}).catch(() => ({}));
            if (result && current === generation) {
                evidence.textContent = [result.level, ...result.findings.map(row => row.rule_id)].filter(Boolean).join(' · ');
            }
        } catch (error) {
            if (current !== generation) return;
            if ([401, 403, 419].includes(error.status)) {
                clear();
                return;
            }
            if (attempted) uncertain = true;
            render({offline: true, unsent: submit && !attempted && !uncertain});
        } finally {
            win.clearTimeout(timeout);
            if (current === generation) {
                busy = false;
                send.disabled = blocked();
                root.setAttribute?.('aria-busy', 'false');
                if (refreshOnReconnect) {
                    refreshOnReconnect = false;
                    void run(false);
                }
            }
        }
    }
    send.addEventListener('click', () => void run(true));
    root.querySelector('[data-assistance-refresh]').addEventListener('click', () => void run(false));
    win.addEventListener('online', () => {
        if (busy) refreshOnReconnect = true;
        else void run(false);
    });
    win.addEventListener(contextChanged, clear);
    win.addEventListener('pagehide', clear);
    clear();
    void run(false);
}

export function installAssistanceInbox(root, fetchApi = apiFetch, win = window) {
    const form = root.querySelector('form');
    const list = root.querySelector('[data-assistance-list]');
    const status = root.querySelector('[role=status]');
    let generation = 0, controller;
    const clear = () => {
        generation++;
        controller?.abort();
        list.replaceChildren();
        status.textContent = '';
    };
    async function load(kiosk, body) {
        clear();
        const current = generation;
        controller = new AbortController();
        const {signal} = controller;
        const path = `/api/v1/kiosks/${kiosk}/assistance`;
        try {
            if (body) {
                try {
                    const {data} = await fetchApi(path, {method: 'POST', body, signal});
                    if (current !== generation) return;
                    status.textContent = [labels[data.status], data.resolved_at ?? data.acknowledged_at].filter(Boolean).join(' · ');
                } catch (error) {
                    if (current !== generation || [401, 403, 419].includes(error.status)) throw error;
                    status.textContent = 'Status berubah atau belum terkonfirmasi. Daftar diperbarui.';
                }
            }
            const {data} = await fetchApi(path, {signal});
            if (current !== generation) return;
            if (!data.requests.length && !status.textContent) status.textContent = 'Tidak ada permintaan aktif.';
            for (const row of data.requests) {
                const card = root.ownerDocument.createElement('article');
                card.dataset.assistanceReason = row.reason;
                card.className = 'border rounded-3 p-3 mb-2';
                const details = root.ownerDocument.createElement('p');
                details.textContent = [row.reason === 'MEASUREMENT_EXHAUSTED' ? 'Kendala sensor' : 'Permintaan bantuan',
                    labels[row.status], row.requested_at, row.acknowledged_at].filter(Boolean).join(' · ');
                const action = root.ownerDocument.createElement('button');
                action.type = 'button';
                action.className = 'kader-btn kader-btn-primary';
                action.dataset.assistanceTransition = row.status;
                action.textContent = row.status === 'REQUESTED' ? 'Terima permintaan' : 'Tandai sudah ditangani';
                action.addEventListener('click', () => void load(kiosk, {
                    request_id: row.id, action: row.status === 'REQUESTED' ? 'ACKNOWLEDGE' : 'RESOLVE',
                }));
                card.append(details, action);
                list.append(card);
            }
        } catch {
            if (current === generation) status.textContent = 'Daftar bantuan tidak tersedia untuk kios ini.';
        }
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        void load(form.elements.kiosk.value);
    });
    win.addEventListener('pagehide', clear);
    win.addEventListener(contextChanged, clear);
}
