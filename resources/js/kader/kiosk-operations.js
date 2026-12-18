import { apiFetch } from '../shared/http.js';

export function installKioskOperations(root) {
    const kiosk = root.querySelector('[name=kiosk_id]');
    const status = root.querySelector('[data-kiosk-status]');
    const details = root.querySelector('[data-kiosk-details]');
    const devices = root.querySelector('[data-kiosk-devices]');
    const activate = root.querySelector('[data-kiosk-activate]');
    const close = root.querySelector('[data-kiosk-close]');
    const reserve = root.querySelector('[data-kiosk-reserve]');
    const refresh = root.querySelector('[data-kiosk-refresh]');
    const handoff = root.querySelector('[data-kiosk-handoff]');
    const context = root.querySelector('[data-handoff-context]');
    const token = root.querySelector('[data-handoff-token]');
    const expiry = root.querySelector('[data-handoff-expiry]');
    const form = root.querySelector('[data-kiosk-reservation-form]');
    const cancel = root.querySelector('[data-kiosk-cancel]');

    let current = null;
    let busy = false;
    let reservedContext = null;

    const validId = value => {
        const id = Number(value);
        if (!Number.isSafeInteger(id) || id < 1) {
            throw new Error('ID tidak valid.');
        }
        return id;
    };

    const api = (path, body) =>
        apiFetch('/api/v1/' + path,
            body === undefined ? {} : { method: 'POST', body })
            .then(response => response.data);

    function clearHandoff() {
        reservedContext = null;
        context.textContent = '';
        token.textContent = '';
        expiry.textContent = '';
        handoff.hidden = true;
    }

    function renderControls() {
        const free = current?.occupancy === 'FREE';
        activate.disabled = busy || !free ||
            current?.status !== 'INACTIVE' ||
            current?.activation_window !== true;
        close.disabled = busy || !free ||
            current?.status !== 'ACTIVE';
        reserve.disabled = busy || reservedContext !== null || !free ||
            current?.status !== 'ACTIVE' ||
            current?.screening_window !== true;
        refresh.disabled = busy;
        kiosk.disabled = busy || reservedContext !== null;
        cancel.disabled = busy || reservedContext === null;
    }

    function render(data) {
        current = data;

        details.textContent = [
            'Kios: ' + data.status,
            'Koneksi tercatat: ' + data.connectivity,
            'Sesi: ' + data.occupancy,
            'Skrining: ' + (data.screening_window ? 'Dibuka' : 'Ditutup'),
            'Konsultasi terjadwal: ' +
                (data.consultation_enabled ? 'Ya' : 'Tidak'),
            'Observasi koneksi: ' + (data.observed_at ?? 'Belum tersedia')
        ].join(' · ');

        devices.replaceChildren();

        for (const device of data.devices ?? []) {
            const item = document.createElement('li');
            item.textContent = [
                device.device_type,
                device.status,
                device.is_authorized ? 'Diotorisasi' : 'Tidak diotorisasi',
                device.simulated ? 'Simulasi' : 'Non-simulasi'
            ].join(' · ');
            devices.append(item);
        }

        if (!devices.children.length) {
            const item = document.createElement('li');
            item.textContent = 'Belum ada perangkat terdaftar.';
            devices.append(item);
        }

        renderControls();
    }

    async function load() {
        const id = validId(kiosk.value);
        render(await api('kiosks/' + id + '/operations'));
    }

    async function run(operation) {
        if (busy) return;
        busy = true;
        renderControls();
        status.textContent = 'Memproses…';

        try {
            await operation();
        } catch (error) {
            current = null;
            details.textContent = 'Status perlu dimuat kembali.';
            devices.replaceChildren();
            status.textContent = ({
                401: 'Sesi berakhir. Silakan masuk kembali.',
                403: 'Akses atau penugasan kios tidak diizinkan.',
                409: 'Status, jadwal, atau konteks tidak memungkinkan tindakan.',
                419: 'Sesi keamanan berakhir. Muat ulang halaman.',
                422: 'Data tidak valid. Periksa kembali input.',
                429: 'Terlalu banyak permintaan. Tunggu sebelum mencoba lagi.'
            })[error.status] ?? 'Permintaan gagal. Periksa input dan koneksi.';
        } finally {
            busy = false;
            renderControls();
        }
    }

    refresh.addEventListener('click', () => run(async () => {
        await load();
        status.textContent = 'Status operasional dimuat.';
    }));

    kiosk.addEventListener('change', () => {
        current = null;
        details.textContent = 'Muat status kios terlebih dahulu.';
        devices.replaceChildren();
        renderControls();
    });

    activate.addEventListener('click', () => run(async () => {
        await api('kiosks/' + validId(kiosk.value) + '/activate', { confirmed: true });
        await load();
        status.textContent = 'Kios berhasil diaktifkan.';
    }));

    close.addEventListener('click', () => {
        if (!window.confirm('Tutup operasional kios?')) return;
        run(async () => {
            await api('kiosks/' + validId(kiosk.value) + '/close', { confirmed: true });
            await load();
            status.textContent = 'Kios berhasil ditutup.';
        });
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (reserve.disabled || reservedContext !== null) return;

        run(async () => {
            const input = new FormData(form);
            const subject = String(input.get('subject_ref') ?? '').trim();

            if (!subject) throw new Error('Kode sintetis diperlukan.');

            const data = await api('identity/contexts', {
                kiosk_id: validId(kiosk.value),
                mode: 'WARGA_SELF',
                subject_ref: subject,
                participant_user_id: validId(input.get('participant_user_id'))
            });

            reservedContext = data.context_id;
            context.textContent = data.context_id;
            token.textContent = data.handoff_token;
            expiry.textContent = data.handoff_expires_at;
            handoff.hidden = false;

            status.textContent =
                'Konteks dibuat. Serahkan kode kepada Warga yang bersangkutan.';

            await load();
        });
    });

    cancel.addEventListener('click', () => {
        if (!reservedContext ||
            !window.confirm('Batalkan konteks identitas ini?')) return;

        run(async () => {
            await api('identity/contexts/' + reservedContext + '/cancel', {
                reason: 'ABANDONED'
            });
            clearHandoff();
            await load();
            status.textContent = 'Konteks dibatalkan.';
        });
    });

    window.addEventListener('pagehide', clearHandoff);
    renderControls();

    if (kiosk.value) {
        run(async () => {
            await load();
            status.textContent = 'Status operasional dimuat.';
        });
    }
}
