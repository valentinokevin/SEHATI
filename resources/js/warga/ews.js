import { apiFetch } from '../shared/http.js';
import { contextChanged } from './context.js';
import { renderMeasurements } from './measurements.js';

const levels = {
    RED: ['Merah — Memerlukan Bantuan Segera', '#FEE4E2', '#B42318'],
    YELLOW: ['Kuning — Perlu Peninjauan Dokter', '#FEF0C7', '#B54708'],
    GREEN: ['Hijau — Pemeriksaan Rutin', '#D1FADF', '#027A48'],
};

export function createResultLoader(fetchApi, render, reset) {
    let generation = 0;
    let controller;
    const clear = () => {
        generation++;
        controller?.abort();
        reset();
    };
    return {
        clear,
        async load(visit = null, revision = null) {
            clear();
            const current = generation;
            controller = new AbortController();
            const signal = controller.signal;
            try {
                if (!visit) {
                    const { data } = await fetchApi('/api/v1/screening/context', { signal });
                    visit = data.visit_id;
                }
                if (!/^[a-f0-9-]{36}$/i.test(visit ?? '')) {
                    if (current === generation) render(null, 'Belum ada pemeriksaan aktif.');
                    return;
                }
                const suffix = revision === null ? '' : '?revision=' + encodeURIComponent(revision);
                const { data } = await fetchApi('/api/v1/visits/' + visit + '/ews' + suffix, { signal });
                if (current !== generation) return;
                if (data?.visit_id !== visit || (revision !== null && Number(revision) !== data.revision)) {
                    render(null, 'Hasil tidak cocok dengan pemeriksaan.');
                    return;
                }
                render(data);
            } catch (error) {
                if (current === generation && error.name !== 'AbortError') {
                    render(null, 'Hasil tidak dapat dimuat. Periksa sesi dan coba lagi.');
                }
            }
        },
    };
}

export function installEws(root, win = window, doc = document) {
    const select = id => root.querySelector('[data-ews-' + id + ']');
    const title = select('title');
    const description = select('description');
    const findings = select('findings');
    const measurements = select('measurements');
    const revision = select('revision');
    const help = select('help');
    const panel = select('panel');
    const resultLink = select('result-link');

    const setContent = (node, text) => {
        if (node) node.textContent = text;
    };
    const render = (data, message = '') => {
        const style = data?.level ? levels[data.level] : null;
        root.dataset.level = style ? data.level : '';
        setContent(title, style?.[0] ?? 'Hasil EWS');
        setContent(description, message || (data?.evaluation_status === 'NOT_EVALUATED'
            ? 'Belum ada penilaian.' : data?.completeness === 'INCOMPLETE'
                ? 'Bukti pemeriksaan belum lengkap atau belum terkonfirmasi.' : 'Simulasi skrining SEHATI.'));
        const values = data?.measurements ?? {};
        // Display only. Eligibility and exact BMI use the pinned server evaluator.
        const weight = Number(values.WEIGHT?.value);
        const height = Number(values.HEIGHT?.value) / 100;
        const bmi = weight > 0 && height > 0 ? (weight / height ** 2).toFixed(2) : null;
        renderMeasurements(root, values, bmi);
        setContent(root.querySelector('[data-visit-label]'), data?.visit_id ?? '');
        setContent(select('level-label'), data?.level ?? '—');
        setContent(select('summary'), data ? Object.keys(data.measurements ?? {}).length + ' parameter tersedia' : '—');
        setContent(select('completeness'), data?.completeness === 'COMPLETE' ? 'Lengkap' : data ? 'Belum lengkap' : '—');
        const progress = select('progress');
        if (progress) progress.style.width = data?.assessment_id ? '100%' : '0%';
        setContent(revision, data?.revision ? 'Revisi ' + data.revision + (data.is_current ? '' : ' · Riwayat') : '');
        if (panel) {
            panel.style.backgroundColor = style?.[1] ?? '#E7F4F1';
            panel.style.color = style?.[2] ?? '#0B4F4A';
        }
        if (help) help.hidden = data?.level !== 'RED';
        if (resultLink) resultLink.hidden = !data?.assessment_id;
        findings?.replaceChildren();
        for (const finding of data?.findings ?? []) {
            const item = doc.createElement('p');
            item.className = 'p-2 mb-0 rounded-3 bg-light small';
            item.textContent = finding.rule_id + ' · ' + finding.reason
                + (finding.eligible === true ? '' : ' · Pemicu lokal');
            findings?.append(item);
        }
        for (const missing of data?.missing_data ?? []) {
            const item = doc.createElement('li');
            item.textContent = [missing.parameter ?? missing.rule_id ?? missing.fact, missing.reason].filter(Boolean).join(' · ');
            findings?.append(item);
        }
        measurements?.replaceChildren();
        for (const [code, value] of Object.entries(data?.measurements ?? {})) {
            const item = doc.createElement('li');
            item.textContent = code + ' · ' + value.value + ' ' + value.unit;
            measurements?.append(item);
        }
    };

    const loader = createResultLoader(apiFetch, render, () => render(null, 'Memuat hasil pemeriksaan…'));
    const refresh = () => loader.load(root.dataset.visit || null, root.dataset.revision || null);
    select('refresh')?.addEventListener('click', refresh);
    win.addEventListener('pagehide', loader.clear);
    win.addEventListener(contextChanged, loader.clear);
    refresh();
}
