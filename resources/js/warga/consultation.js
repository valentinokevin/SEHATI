import { apiFetch } from '../shared/http.js';
import { contextChanged } from './context.js';

export function installConsultation(root, win = window) {
    const status = root.querySelector('[data-consultation-status]');
    const controls = [...root.querySelectorAll('[data-consultation-action]')];
    const instructions = root.querySelector('[data-consultation-instructions]');
    const notes = root.querySelector('[data-consultation-notes]');
    const appointment = root.dataset.appointment;
    const path = '/api/v1/appointments/' + encodeURIComponent(appointment) + '/session';
    let generation = 0;
    let busy = false;
    let controller;
    function clear() {
        generation++;
        controller?.abort();
        busy = false;
        for (const button of controls) button.disabled = true;
        if (notes) notes.value = '';
        delete status.dataset.state;
        if (instructions) instructions.hidden = true;
        delete status.dataset.lastAction;
        status.textContent = 'Status reservasi belum tersedia.';
    }
    function render(row) {
        status.dataset.state = row.status;
        if (instructions && row.status === 'COMPLETED') {
            instructions.href = '/warga/review/instructions?visit=' + encodeURIComponent(row.visit_id);
            instructions.hidden = false;
        }
        status.textContent = row.status + ' · ' + row.start_at.slice(11,16) + '–' + row.end_at.slice(11,16) + ' WIB';
        for (const button of controls) {
            button.disabled = !({
                JOIN: row.can_join,
                COMPLETE: row.status === 'IN_PROGRESS',
                NO_SHOW: row.can_mark_no_show,
                CANCEL: row.status === 'BOOKED' && (notes || row.patient_can_cancel),
            })[button.dataset.consultationAction];
        }
    }
    async function run(action) {
        if (busy || !/^[0-9a-f-]{36}$/i.test(appointment)) return;
        busy = true;
        controller = new AbortController();
        const {signal} = controller;
        const current = generation;
        try {
            let options = {signal};
            if (action) {
                const body = {action};
                if (action === 'CANCEL' && notes) {
                    const reason = win.prompt('Alasan pembatalan');
                    if (!reason?.trim()) return;
                    body.reason = reason.trim();
                }
                if (action === 'COMPLETE' && notes.value.trim()) body.notes = notes.value.trim();
                options = {signal, method:'POST', body};
            }
            const {data} = await apiFetch(path, options);
            if (generation === current) {
                render(data);
                if (action) status.dataset.lastAction = action;
            }
        } catch {
            if (generation === current) {
                clear();
                status.textContent = 'Tindakan tidak dapat dikonfirmasi. Periksa status reservasi.';
            }
        } finally {
            if (generation === current) busy = false;
        }
    }
    root.querySelector('[data-consultation-refresh]').addEventListener('click', () => void run());
    for (const button of controls) button.addEventListener('click', () => void run(button.dataset.consultationAction));
    win.addEventListener(contextChanged, clear);
    win.addEventListener('pagehide', clear);
    clear();
    void run();
}

export function installConsultationHandover(form, win = window) {
    const status = form.querySelector('[role=status]');
    const button = form.querySelector('button');
    let controller;
    const clear = () => {
        controller?.abort();
        status.textContent = '';
        form.reset();
        button.disabled = false;
    };
    win.addEventListener(contextChanged, clear);
    win.addEventListener('pagehide', clear);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        const action = form.elements.action.value;
        const reason = form.elements.reason.value.trim();
        if (action === 'CANCEL' && !reason) {
            status.textContent = 'Isi alasan pembatalan.';
            return;
        }
        const id = form.elements.appointment.value;
        controller = new AbortController();
        const {signal} = controller;
        button.disabled = true;
        try {
            const {data} = await apiFetch('/api/v1/appointments/' + encodeURIComponent(id) + '/session', {
                method: 'POST', signal, body: {action, ...(action === 'CANCEL' ? {reason} : {})},
            });
            if (!signal.aborted) status.textContent = (action === 'RELEASE_SCREENING' ? 'Skrining diserahkan · ' : '') + data.status;
        } catch {
            if (!signal.aborted) status.textContent = 'Tindakan reservasi belum dikonfirmasi.';
        } finally {
            if (!signal.aborted) button.disabled = false;
        }
    });
}
