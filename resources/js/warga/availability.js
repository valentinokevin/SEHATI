import { apiFetch } from '../shared/http.js';
import { contextChanged } from './context.js';

export function createAvailabilityLoader(fetchApi, render) {
    let controller;
    let generation = 0;
    function clear(message = '') {
        generation++;
        controller?.abort();
        render(null, message);
    }
    async function load(date, doctor) {
        clear('Memuat jadwal…');
        const current = generation;
        controller = new AbortController();
        const {signal} = controller;
        try {
            let visitId;
            let path = '/api/v1/doctor/appointments?date=' + encodeURIComponent(date) + '&session_links=1';
            if (!doctor) {
                const {data: context} = await fetchApi('/api/v1/screening/context', {signal});
                if (current !== generation) return;
                if (!context.visit_id) {
                    render(null, 'Belum ada pemeriksaan aktif.');
                    return;
                }
                visitId = context.visit_id;
                path = '/api/v1/slots?visit_id=' + encodeURIComponent(context.visit_id) + '&date=' + encodeURIComponent(date);
            }
            const {data} = await fetchApi(path, {signal});
            if (current === generation) render(data, '', visitId);
        } catch {
            if (current === generation) render(null, 'Jadwal tidak dapat dimuat.');
        }
    }
    return {clear, load};
}

export function installAvailability(root, win = window) {
    const doc = root.ownerDocument;
    const find = selector => root.querySelector(selector);
    const date = find('[data-availability-date]');
    const status = find('[data-availability-status]');
    const list = find('[data-availability-slots]');
    const appointments = find('[data-availability-appointments]');
    const selected = find('[data-availability-selection]');
    const occupied = find('[data-availability-occupied]');
    const count = find('#available-count');
    const observedDate = find('#reservation-date');
    const doctor = root.dataset.availability === 'doctor';
    const time = row => row.start_at.slice(11, 16) + '–' + row.end_at.slice(11, 16) + ' WIB';
    const confirm = find('#confirmScheduleBtn');
    const booking = find('[data-booking-result]');
    let selection;
    let bookingBusy = false;
    let generation = 0;
    const loader = createAvailabilityLoader(apiFetch, (data, message, visitId) => {
        generation++;
        selection = undefined;
        if (confirm) confirm.disabled = true;
        booking?.replaceChildren();
        list?.replaceChildren();
        appointments?.replaceChildren();
        if (occupied) occupied.hidden = !data?.kiosk_occupied;
        if (selected) selected.textContent = 'Belum ada slot dipilih.';
        if (count) count.textContent = data ? data.slots.filter(row => row.is_available).length + ' / 6' : '— / 6';
        if (observedDate) observedDate.textContent = data?.date ?? '';
        status.textContent = message || (data.slots.length ? data.slots.length + ' slot pada ' + data.date : 'Tidak ada slot pada ' + data.date + '.');
        if (!data) return;
        for (const row of data.slots) {
            if (!list) break;
            const item = doc.createElement(doctor ? 'article' : 'button');
            item.className = doctor ? 'appointment-slot' : 'btn sehati-btn-soft col-6';
            item.textContent = time(row);
            if (doctor) {
                item.textContent += row.is_available ? ' · Ketersediaan diaktifkan' : ' · Tidak tersedia';
            } else {
                item.type = 'button';
                item.dataset.availabilitySlot = String(row.slot_id);
                item.addEventListener('click', () => {
                    if (bookingBusy) return;
                    for (const button of list.children) button.classList.toggle('active', button === item);
                    selected.textContent = data.date + ' · ' + time(row);
                    selection = {visit_id: visitId, slot_id: row.slot_id};
                    confirm.disabled = false;
                });
            }
            list.append(item);
        }
        for (const row of data.appointments ?? []) {
            const item = doc.createElement('article');
            item.className = 'reservation-card';
            item.textContent = time(row) + ' · ' + row.status;
            if (['BOOKED', 'IN_PROGRESS'].includes(row.status)) {
                const link = doc.createElement('a');
                link.href = '/dokter/telemedicine/session?appointment=' + encodeURIComponent(row.appointment_id);
                link.textContent = 'Lihat sesi';
                item.append(' · ', link);
            }
            appointments.append(item);
        }
        if (appointments && !data.appointments.length) appointments.textContent = 'Belum ada reservasi.';
    });
    const refresh = () => {
        const value = date?.value ?? root.dataset.date;
        for (const day of root.querySelectorAll('[data-availability-day]')) {
            day.classList.toggle('active', day.dataset.availabilityDay === value);
        }
        if (value) void loader.load(value, doctor);
        else loader.clear('Pilih tanggal konsultasi.');
    };
    confirm?.addEventListener('click', async () => {
        if (!selection || confirm.disabled || bookingBusy) return;
        bookingBusy = true;
        confirm.disabled = true;
        const current = generation;
        const body = selection;
        try {
            const {data} = await apiFetch('/api/v1/appointments', {method: 'POST', body});
            if (current !== generation) return;
            selection = undefined;
            const link = doc.createElement('a');
            link.href = '/warga/telemedicine/session?appointment=' + encodeURIComponent(data.appointment_id);
            link.textContent = 'Lihat reservasi';
            booking.replaceChildren('Reservasi tercatat · ', link);
            selected.textContent = 'ID reservasi: ' + data.appointment_id;
        } catch (error) {
            if (current !== generation) return;
            const value = date.value;
            await loader.load(value, doctor);
            if (generation === current + 2 && error.status === 409) {
                status.textContent = 'Jadwal berubah. Pilih kembali dari daftar terbaru.';
            } else if (generation === current + 2) {
                booking.textContent = 'Reservasi belum dapat dikonfirmasi.';
            }
        } finally {
            bookingBusy = false;
        }
    });
    date?.addEventListener('change', refresh);
    for (const day of root.querySelectorAll('[data-availability-day]')) {
        day.addEventListener('click', () => {
            date.value = day.dataset.availabilityDay;
            refresh();
        });
    }
    const clear = () => loader.clear('Konteks jadwal telah berubah.');
    win.addEventListener(contextChanged, clear);
    win.addEventListener('pagehide', clear);
    refresh();
}
