import { apiFetch } from '../shared/http.js';
import { contextChanged } from './context.js';

const endpoints = {review: 'reviews', prescription: 'prescriptions', referral: 'referrals'};
const encode = encodeURIComponent;
const localTime = value => value ? new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta', dateStyle: 'medium', timeStyle: 'short',
}).format(new Date(value)) + ' WIB' : '—';

export function prescriptionActions(data) {
    const review = data.review;
    const latestCompleted = review?.status === 'COMPLETED' && review.doctor_user_id === data.current_doctor_id
        ? review.id : null;
    const draft = data.draft_prescription;
    const issued = data.prescription?.doctor_user_id === data.current_doctor_id ? data.prescription : null;
    const target = draft ?? issued;
    return {
        DRAFT: latestCompleted && !data.prescription && !data.has_unresolved_prescription
            ? {review_id: latestCompleted} : null,
        CORRECT: latestCompleted && issued && !data.has_unresolved_prescription
            ? {review_id: latestCompleted, prescription_id: issued.id} : null,
        ISSUE: latestCompleted && draft?.doctor_review_id === latestCompleted
            ? {review_id: draft.doctor_review_id, prescription_id: draft.id} : null,
        CANCEL: target ? {review_id: target.doctor_review_id, prescription_id: target.id} : null,
    };
}

export function installDoctorWorkflow(root, win = window) {
    const mode = root.dataset.doctorWorkflow;
    const status = root.querySelector('[data-doctor-status]');
    const content = root.querySelector('[data-doctor-content]');
    const links = root.querySelector('[data-doctor-links]');
    const form = root.querySelector('[data-doctor-form]');
    const queue = root.querySelector('[data-queue-list]');
    const filter = root.querySelector('[data-queue-filter]');
    const nav = [...root.querySelectorAll('[data-queue-page]')];
    let visit = root.dataset.visit, data, controller, page = 1, busy = false, pending;
    const doc = root.ownerDocument;
    const node = (name, text, classes = '') => {
        const item = doc.createElement(name);
        item.textContent = text;
        item.className = classes;
        return item;
    };
    const addLink = (container, name, path) => {
        const link = node('a', name, 'btn btn-outline-primary btn-sm');
        link.href = path;
        container.append(link);
    };
    const clear = () => {
        controller?.abort();
        busy = false;
        pending = data = undefined;
        content?.replaceChildren();
        queue?.replaceChildren();
        if (form) { form.hidden = true; form.reset(); }
        if (links) links.hidden = true;
        for (const button of nav) button.disabled = true;
        status.textContent = 'Data belum tersedia.';
    };
    function section(title, value) {
        const block = node('section', '', 'border rounded-3 p-3 mb-2');
        block.append(node('h2', title, 'h6 fw-bold'));
        if (value === null || value === undefined || value === '' || (Array.isArray(value) && !value.length)) {
            block.append(node('p', 'Belum tersedia', 'text-secondary small'));
        } else if (typeof value === 'string') {
            block.append(node('p', value, 'small mb-0'));
        } else {
            const dataNode = node('pre', JSON.stringify(value, null, 2), 'small mb-0');
            dataNode.style.whiteSpace = 'pre-wrap';
            block.append(dataNode);
        }
        content.append(block);
    }
    function rxLine() {
        const list = form.querySelector('[data-rx-items]');
        if (list.children.length >= 10) return;
        const line = node('fieldset', '', 'border rounded-3 p-3 mb-2');
        for (const [name,label] of [['medication_name','Nama obat'],['dosage_text','Dosis'],['frequency_text','Frekuensi'],
            ['duration_text','Durasi'],['quantity_text','Jumlah'],['instructions','Instruksi item']]) {
            const wrapper = node('label', label, 'form-label d-block');
            const input = doc.createElement('input');
            input.name = name;
            input.className = 'form-control';
            input.maxLength = 120;
            wrapper.append(input);
            line.append(wrapper);
        }
        const remove = node('button', 'Hapus item', 'btn btn-outline-secondary btn-sm');
        remove.type = 'button';
        remove.addEventListener('click', () => line.remove());
        line.append(remove);
        list.append(line);
    }
    function renderVisit() {
        content.replaceChildren();
        if (links) {
            for (const link of links.querySelectorAll('[data-visit-link]')) {
                const url = new URL(link.href);
                url.searchParams.set('visit', visit);
                link.href = url.href;
            }
            links.hidden = false;
        }
        if (mode === 'detail') {
            section('Pasien', data.patient ? [data.patient.name, data.patient.birth_date, data.patient.sex] : null);
            const ews = data.ews;
            section('EWS otomatis · ' + (ews.level ?? 'Belum tersedia'), {
                versi: ews.rule_version, temuan: ews.findings, bukti_belum_lengkap: ews.missing_data,
            });
            section('Pengukuran dan provenance', data.measurements);
            section('Keluhan dan tanda bahaya', data.symptoms);
            section('Riwayat kondisi, obat dan alergi', data.health_profile);
            section('Riwayat kunjungan dalam penugasan', data.visit_history);
            section('Bantuan', data.assistance);
            section('Status sinkronisasi tercatat', data.sync);
            section('Konsultasi dan catatan simulasi', data.consultations);
        }
        if (['detail','instructions','review'].includes(mode)) {
            section('Peninjauan dokter · ' + (data.review?.status ?? 'PENDING'), data.review?.assessment);
            section('Arahan dokter', data.review?.instructions);
            section('Tindak lanjut', data.review?.follow_up);
            section('Keputusan dokter', data.review?.disposition);
        }
        if (['prescription','instructions'].includes(mode)) {
            const show = (title, row) => section(title, row ? {
                versi: row.version, status: row.status, diterbitkan: localTime(row.issued_at),
                instruksi: row.instructions, item: row.items,
            } : null);
            show(data.prescription_label, data.prescription);
            if (mode === 'prescription') {
                show('Draf resep simulasi', data.draft_prescription);
                if (data.draft_prescription && !prescriptionActions(data).ISSUE) {
                    section('Draf merujuk peninjauan sebelumnya', 'Batalkan draf ini sebelum menyiapkan resep berdasarkan peninjauan terbaru.');
                }
            }
        }
        if (mode === 'referral') section('Catatan rujukan simulasi', data.referrals);
        if (!form) return;
        form.hidden = false;
        const r = data.review;
        if (mode === 'review') {
            for (const key of ['assessment','instructions','follow_up','disposition']) form.elements[key].value = r?.[key] ?? '';
        }
        if (mode === 'review' && data.has_unresolved_prescription) {
            section('Penyelesaian kunjungan', 'Terbitkan atau batalkan draf resep sebelum menyelesaikan kunjungan.');
        }
        const rxActions = mode === 'prescription' ? prescriptionActions(data) : {};
        const allowed = {
            START: data.can_start_review,
            SAVE: r?.status === 'IN_REVIEW' && !data.can_start_review, FINALIZE: r?.status === 'IN_REVIEW' && !data.can_start_review,
            CORRECT: mode === 'review' ? r?.status === 'COMPLETED' : Boolean(rxActions.CORRECT),
            COMPLETE_VISIT: r?.status === 'COMPLETED' && data.visit_status === 'IN_PROGRESS' && !data.has_unresolved_prescription,
            DRAFT: Boolean(rxActions.DRAFT),
            ISSUE: Boolean(rxActions.ISSUE),
            CANCEL: mode === 'prescription' ? Boolean(rxActions.CANCEL) : data.referrals?.some(row => row.status === 'RECORDED'),
            RECORD: !data.referrals?.some(row => row.status === 'RECORDED'),
            RESOLVE: data.referrals?.some(row => row.status === 'RECORDED'),
        };
        for (const button of form.querySelectorAll('button[value]')) button.disabled = !allowed[button.value];
    }
    async function load() {
        controller?.abort();
        const current = new AbortController();
        controller = current;
        const {signal} = current;
        try {
            if (queue) {
                const params = new URLSearchParams({page});
                for (const [key,value] of new FormData(filter)) if (value) params.set(key,value);
                const {data: result} = await apiFetch('/api/v1/doctor/queue?' + params, {signal});
                if (signal.aborted) return;
                queue.replaceChildren();
                for (const row of result.visits) {
                    const card = node('article', '', 'border rounded-3 p-3 mb-2');
                    card.append(node('p', [row.level ?? 'EWS belum tersedia', row.patient_name, row.review_status].join(' · '), 'fw-bold'));
                    for (const appointment of row.consultations) card.append(node('p', localTime(appointment.start_at) + ' · ' + appointment.status, 'small'));
                    addLink(card, 'Buka detail', '/dokter/queue/show?visit=' + encode(row.visit_id));
                    queue.append(card);
                }
                nav[0].disabled = result.page <= 1;
                nav[1].disabled = result.page >= result.last_page;
                status.textContent = 'Kunjungan dalam penugasan: ' + result.total;
                return;
            }
            if (!visit && mode === 'instructions') {
                const session = await apiFetch('/api/v1/screening/context', {signal});
                if (signal.aborted) return;
                visit = session.data.visit_id;
            }
            if (!visit) { status.textContent = 'Pilih kunjungan terlebih dahulu.'; return; }
            const result = await apiFetch('/api/v1/visits/' + encode(visit) + '/review', {signal});
            if (signal.aborted) return;
            data = result.data;
            renderVisit();
            status.textContent = 'Data tercatat di server.';
        } catch {
            if (!signal.aborted) {
                clear();
                status.textContent = 'Data tidak tersedia untuk sesi ini.';
            }
        }
    }
    async function submit(event) {
        event.preventDefault();
        if (busy || !data) return;
        const action = event.submitter?.value;
        if (!action) return;
        const fields = new FormData(form);
        const value = key => String(fields.get(key) ?? '').trim();
        const body = {action};
        if (mode === 'review') {
            body.expected_revision = data.review_revision;
            if (['SAVE','FINALIZE','CORRECT'].includes(action)) {
                for (const field of ['assessment','instructions','follow_up','disposition']) body[field] = value(field);
                if (action === 'CORRECT') body.revision_reason = value('revision_reason');
            }
        } else if (mode === 'prescription') {
            const association = prescriptionActions(data)[action];
            if (!association) return;
            Object.assign(body, association);
            if (['DRAFT','CORRECT'].includes(action)) {
                body.items = [...form.querySelectorAll('[data-rx-items] fieldset')].map(line => Object.fromEntries(
                    [...line.querySelectorAll('input')].filter(input => input.value.trim()).map(input => [input.name,input.value.trim()])
                ));
                if (value('instructions')) body.instructions = value('instructions');
            }
            if (action === 'ISSUE') body.confirmed = fields.has('confirmed');
            if (['CORRECT','CANCEL'].includes(action)) body.reason = value('reason');
        } else {
            body.reason = value('reason');
            if (action === 'RECORD') {
                body.facility_name = value('facility_name');
                if (value('instructions')) body.instructions = value('instructions');
            } else body.referral_id = data.referrals.find(row => row.status === 'RECORDED')?.id;
        }
        const fingerprint = JSON.stringify(body);
        if (pending?.fingerprint !== fingerprint) pending = {fingerprint, id: win.crypto.randomUUID()};
        busy = true;
        const signal = controller.signal;
        try {
            await apiFetch('/api/v1/doctor/visits/' + encode(visit) + '/' + endpoints[mode], {
                method:'POST', body:{...body, request_id:pending.id},signal,
            });
            if (signal.aborted) return;
            pending = undefined;
            form.reset();
            if (mode === 'prescription' && ['DRAFT','CORRECT'].includes(action)) {
                form.querySelector('[data-rx-items]').replaceChildren();
                rxLine();
            }
            await load();
        } catch (error) {
            if (signal.aborted) return;
            if ([401,403,419].includes(error.status)) clear();
            if (error.status === 409) await load();
            status.textContent = 'Perubahan belum dikonfirmasi. Periksa data dan status terbaru.';
        } finally { busy = false; }
    }
    form?.addEventListener('submit', event => void submit(event));
    filter?.addEventListener('submit', event => { event.preventDefault(); page = 1; void load(); });
    for (const button of nav) button.addEventListener('click', () => { page += Number(button.dataset.queuePage); void load(); });
    if (mode === 'prescription') {
        form.querySelector('[data-rx-add]').addEventListener('click', rxLine);
        rxLine();
    }
    win.addEventListener(contextChanged, clear);
    win.addEventListener('pagehide', clear);
    void load();
}
