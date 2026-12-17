import { apiFetch } from '../shared/http.js';
import { clearScreeningContext, contextChanged } from './context.js';
import { renderMeasurements } from './measurements.js';

const api = (path, body) => apiFetch('/api/v1/' + path, body === undefined ? {} : { method: 'POST', body })
    .then(response => response.data);

function selected(form, field) {
    const raw = form.get(field);
    return raw === 'yes' ? true : raw === 'no' ? false : null;
}

function answers(form) {
    const danger = ['reported_danger_signs', 'unresponsive', 'severe_breathing_difficulty', 'central_cyanosis',
        'active_seizure', 'heavy_bleeding', 'acute_chest_pain', 'acute_abdominal_pain',
        'persistent_severe_headache', 'vision_changes'];
    const symptoms = ['unexplained_complaint', 'unaddressed_control', 'no_individual_oxygen_target_reported'];
    return {
        danger_signs: Object.fromEntries(danger.map(key => [key, selected(form, key)])),
        symptoms: Object.fromEntries(symptoms.map(key => [key, selected(form, key)])),
        condition_change: form.get('condition_change') || null,
        chief_complaint: form.get('chief_complaint') || null,
        duration_text: form.get('duration_text') || null,
        severity: form.get('severity') || null,
    };
}

const measurementReads = new WeakMap();

async function readMeasurements(root) {
    const request = {};
    measurementReads.set(root, request);
    const context = await api('screening/context');
    const data = await api('visits/' + context.visit_id + '/measurements');
    const current = await api('screening/context');
    if (!root.isConnected || current.visit_id !== context.visit_id || measurementReads.get(root) !== request) return null;
    const values = Object.fromEntries(data.measurements.filter(row => row.quality === 'VALID')
        .map(row => [row.parameter, row]));
    // The progress endpoint can display a legacy member before its pair is complete.
    for (const group of data.incomplete_acquisitions) {
        if (group === 'BLOOD_PRESSURE') {
            delete values.SBP;
            delete values.DBP;
        } else if (group === 'PULSE_OXIMETER') {
            delete values.SPO2;
            delete values.PULSE;
        }
    }
    renderMeasurements(root, values, data.bmi_kg_m2);
    const count = root.querySelector('[data-acquisition-count]');
    if (count) count.textContent = Object.keys(values).length + ' parameter diterima';
    const label = root.querySelector('[data-visit-label]');
    if (label) label.textContent = data.visit_id ?? context.visit_id;
    return data;
}

const operations = {
    async identify(form, root) {
        if (form.get('accepted') !== 'yes') return 'Persetujuan diperlukan.';
        const context_id = form.get('context_id');
        const { consent_id } = await api('identity/consents', { context_id, handoff_token: form.get('handoff_token'),
            accepted: true, policy_version: 'identity-demo-v1' });
        const { verification_id } = await api('identity/verifications', { context_id, consent_id, fixture_id: form.get('fixture_id') });
        const locator = { context_id, consent_id, verification_id };
        const { masked_profile } = await api('identity/patients/resolve', locator);
        const confirm = root.querySelector('[data-confirm-profile]');
        confirm.hidden = false;
        root.querySelector('[data-identity-status]').textContent = 'Terverifikasi';
        root.querySelector('[data-identity-name]').textContent = masked_profile.name_initials;
        root.querySelector('[data-identity-details]').textContent = masked_profile.birth_year
            ? 'Tahun lahir ' + masked_profile.birth_year : 'Tahun lahir belum tercatat';
        confirm.onclick = async () => {
            try {
                await api('identity/patients/confirm', { ...locator, patient_id: masked_profile.patient_id, confirmed: true });
                await api('screening/contexts', { context_id, confirmed: true });
                clearScreeningContext();
                window.location.assign(root.dataset.next);
            } catch {
                root.querySelector('[role=status]').textContent = 'Profil tidak dapat dikonfirmasi.';
            }
        };
        return 'Periksa profil yang diverifikasi.';
    },
    async enrollment(form, root) {
        switch (form.get('operation')) {
        case 'begin': {
            const data = await api('enrollment/pairing/start', {});
            root.querySelector('[name=pairing_id]').value = data.pairing_id;
            return 'Berikan ID pasangan kepada petugas.';
        }
        case 'verify': {
            if (form.get('accepted') !== 'yes') return 'Persetujuan diperlukan.';
            const pairing_id = form.get('pairing_id');
            await api('enrollment/pairing/redeem', { pairing_id, pairing_code: form.get('pairing_code') });
            await api('enrollment/consent', { pairing_id, accepted: true, policy_version: 'identity-demo-v1' });
            await api('enrollment/verify', { pairing_id, fixture_id: form.get('fixture_id') });
            return 'Identitas terverifikasi. Buat kata sandi.';
        }
        case 'complete':
            await api('enrollment/complete', { pairing_id: form.get('pairing_id'), password: form.get('password'),
                password_confirmation: form.get('password_confirmation') });
            window.location.assign(root.dataset.next);
            return '';
        }
        return '';
    },
    async bind(form) {
        await api('screening/contexts', { context_id: form.get('context_id'), binding_code: form.get('binding_code'), confirmed: true });
        clearScreeningContext();
        return 'Sesi pemeriksaan aktif.';
    },
    async consent(form, root) {
        if (form.get('accepted') !== 'yes') return 'Persetujuan diperlukan.';
        const context = await api('screening/context');
        const data = await api('visits', { context_id: context.context_id, decision_ref: context.decision_ref,
            policy_version: context.policy_version, accepted: true, answers: answers(form) });
        const result = await api('visits/' + data.visit_id + '/ews');
        window.location.assign(result.level === 'RED' ? root.dataset.ews : root.dataset.next);
        return '';
    },
    async plan(form, root) {
        const context = await api('screening/context');
        const input = { context_id: context.context_id, expected_version: Number(form.get('version')) };
        if (input.expected_version === 0) {
            const special = selected(form, 'special');
            input.changes = { is_pregnant: selected(form, 'pregnancy'), is_postpartum: selected(form, 'postpartum'),
                special_conditions: special === false ? [] : null };
        }
        const data = await api('visits/' + context.visit_id + '/start', input);
        if (data.status !== 'IN_PROGRESS') return data.plan.unresolved.join(' · ');
        window.location.assign(root.dataset.next);
        return '';
    },
    async attempt(form) {
        const context = await api('screening/context');
        const device = Number(form.get('device_id'));
        if (!Number.isSafeInteger(device) || device < 1) return 'Masukkan ID perangkat yang sah.';
        const data = await api('visits/' + context.visit_id + '/measurement-attempts', {
            group: form.get('group'), device_id: device, request_id: crypto.randomUUID(),
        });
        return 'Pengukuran aktif · ' + data.attempt_id;
    },
    async validation(form, root) {
        const data = await readMeasurements(root);
        if (!data) return 'Pemeriksaan berubah.';
        root.querySelector('[data-validation-progress]').style.width =
            100 * data.required.filter(code => data.valid.includes(code)).length / Math.max(1, data.required.length) + '%';
        root.querySelector('[data-process-result]').hidden = false;
        return data.measurement_complete ? 'Pengukuran lengkap.' : [
            ...data.missing, ...data.retry_required, ...data.unavailable, ...data.incomplete_acquisitions,
        ].join(' · ');
    },
    async confirm(form, root) {
        const path = 'visits/' + form.get('visit_id') + '/ews';
        const data = await api(path);
        if (form.get('operation') === 'read') {
            root.dataset.expectedRevision = data.revision ?? '';
            root.dataset.expectedVisit = data.visit_id;
            return [data.level ?? 'Belum ada kategori', data.evaluation_status, 'Revisi ' + (data.revision ?? '—')].join(' · ');
        }
        if (data.visit_id !== root.dataset.expectedVisit || String(data.revision) !== root.dataset.expectedRevision) {
            return 'Bukti sudah berubah. Muat kembali hasil sebelum mengonfirmasi.';
        }
        const observations = {};
        for (const [key, scope] of Object.entries(data.confirmation_scopes ?? {})) {
            const value = selected(form, key);
            if (value !== null) observations[key] = { scope, value };
        }
        const result = await api(path + '/confirmations', { expected_revision: data.revision, observations });
        return [result.level ?? 'Belum ada kategori', result.evaluation_status, 'Revisi ' + result.revision].join(' · ');
    },
    async authorize(form) {
        const data = await api('enrollment/pairing/authorize', { pairing_id: form.get('pairing_id'),
            kiosk_id: Number(form.get('kiosk_id')), subject_ref: form.get('subject_ref') });
        return 'Kode pasangan · ' + data.pairing_code;
    },
};

export function installScreening(root) {
    const status = root.querySelector('[role=status]');
    const symptomStep = root.querySelector('[data-symptom-step]');
    const consentStep = root.querySelector('[data-consent-step]');
    const showConsent = show => {
        if (!symptomStep || !consentStep) return;
        symptomStep.hidden = show;
        consentStep.hidden = !show;
        (show ? consentStep.querySelector('input') : symptomStep.querySelector('input'))?.focus();
    };
    root.querySelector('[data-show-consent]')?.addEventListener('click', () => showConsent(true));
    root.querySelector('[data-edit-symptoms]')?.addEventListener('click', () => showConsent(false));
    root.querySelectorAll('.step-tab-btn').forEach(tab => tab.addEventListener('click', () => {
        root.querySelectorAll('.step-tab-btn').forEach(button => {
            button.classList.toggle('active', button === tab);
            root.querySelector('#stepPanel' + button.dataset.step)?.classList.toggle('d-none', button !== tab);
        });
    }));
    const audio = root.querySelector('#panduanAudioPlayer');
    const audioToggle = root.querySelector('#audioGuideBtn');
    if (audio && audioToggle) {
        audioToggle.addEventListener('click', () => {
            if (audio.paused) audio.play().catch(() => { status.textContent = 'Panduan audio tidak dapat diputar.'; });
            else audio.pause();
        });
        for (const event of ['play', 'pause', 'ended']) {
            audio.addEventListener(event, () => {
                audioToggle.setAttribute('aria-pressed', String(!audio.paused));
                audioToggle.textContent = audio.paused ? '▶' : 'Ⅱ';
            });
        }
    }
    root.querySelector('[data-read-measurements]')?.addEventListener('click', async () => {
        try {
            await readMeasurements(root);
        } catch {
            status.textContent = 'Pembacaan tidak dapat dimuat.';
        }
    });
    root.addEventListener('submit', async event => {
        event.preventDefault();
        const operation = operations[root.dataset.screeningStep];
        if (!operation) return;
        const status = root.querySelector('[role=status]');
        const form = new FormData(root, event.submitter);
        const buttons = [...root.querySelectorAll('button[type=submit]')];
        for (const button of buttons) button.disabled = true;
        status.textContent = 'Memproses…';
        try {
            status.textContent = await operation(form, root);
        } catch (error) {
            status.textContent = error.status === 401 ? 'Sesi berakhir. Silakan masuk kembali.'
                : 'Permintaan tidak berhasil. Periksa data dan konteks pemeriksaan.';
        } finally {
            for (const button of buttons) button.disabled = false;
        }
    });
    const reset = () => {
        measurementReads.delete(root);
        audio?.pause();
        root.reset();
        renderMeasurements(root, {});
        showConsent(false);
        status.textContent = '';
    };
    window.addEventListener('pagehide', reset);
    window.addEventListener(contextChanged, reset);
}
