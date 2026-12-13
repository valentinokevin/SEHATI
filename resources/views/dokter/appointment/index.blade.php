
{{-- REQ-D08: Jadwal Telemedicine --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.appointment-styles')

@php
    $isLocal = app()->environment('local');

    $today = now('Asia/Jakarta')->toDateString();
    $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

    $serviceHours = [
        '13.00 – 13.30',
        '13.30 – 14.00',
        '14.00 – 14.30',
        '14.30 – 15.00',
        '15.00 – 15.30',
        '15.30 – 16.00',
    ];
@endphp

<div class="doctor-dashboard doctor-review doctor-appointment"
     id="appointment-page"
     data-today="{{ $today }}"
     data-tomorrow="{{ $tomorrow }}">

    @include('dokter.partials.navbar')

    <div class="review-content">

        {{-- HEADER HALAMAN --}}
        <header class="review-page-header">

            <div class="review-breadcrumb">
                PORTAL DOKTER / JADWAL KONSULTASI
            </div>

            <h1>Jadwal Telemedicine</h1>

            <p>
                Kelola ketersediaan sesi konsultasi, reservasi,
                dan pengajuan penjadwalan ulang warga di kios mitra.
            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}
        <div class="review-integration-note" role="status">
            Preview antarmuka. Seluruh contoh reservasi merupakan
            data sintetis. Pengaturan belum terhubung ke database.
        </div>

        {{-- STATUS PELAYANAN --}}
        <section class="review-card">

            <h2>Status Pelayanan &amp; Piket</h2>

            <div class="appointment-stat-grid">

                <div class="appointment-stat">
                    <span>JAM PEMERIKSAAN</span>
                    <strong>08.00 – 12.00</strong>
                    <small>WIB</small>
                </div>

                <div class="appointment-stat">
                    <span>JAM TELEMEDICINE</span>
                    <strong>13.00 – 16.00</strong>
                    <small>WIB</small>
                </div>

                <div class="appointment-stat">
                    <span>DURASI KONSULTASI</span>
                    <strong>30 menit</strong>
                    <small>Per sesi konsultasi</small>
                </div>

            </div>

        </section>

        {{-- PENGATURAN KETERSEDIAAN --}}
        <section class="review-card">

            <h2>Pengaturan Ketersediaan Dokter</h2>

            <div class="appointment-doctor">

                <div class="appointment-avatar">

                    <svg width="28"
                         height="28"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.6"
                         aria-hidden="true">

                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 22v-3a8 8 0 0 1 16 0v3"/>

                    </svg>

                </div>

                <div>

                    <strong>
                        {{ auth()->user()?->name ?? 'Dokter Mitra' }}
                    </strong>

                    <small>Dokter Mitra SEHATI</small>

                </div>

            </div>

            <p class="appointment-description">
                Pilih tanggal dan aktifkan sesi konsultasi
                yang dapat Anda layani.
            </p>

            {{-- PEMILIHAN TANGGAL --}}
            <div class="appointment-date-panel">

                <div class="appointment-date-group">

                    <label for="appointment-date">
                        TANGGAL PELAYANAN
                    </label>

                    <input type="date"
                           id="appointment-date"
                           class="form-control"
                           value="{{ $today }}"
                           min="{{ $today }}"
                           @disabled(!$isLocal)>

                </div>

                <div class="appointment-capacity">

                    <span>SLOT KOSONG</span>

                    <strong id="available-count">— / 6</strong>

                    <small>Belum termasuk sesi terpesan</small>

                </div>

            </div>

            {{-- DAFTAR SLOT --}}
            <div class="appointment-slot-list">

                @foreach($serviceHours as $index => $time)

                    <div class="appointment-slot"
                         data-slot="{{ $index }}">

                        <div class="appointment-slot-time">

                            <span>SESI {{ $index + 1 }}</span>

                            <strong>{{ $time }} WIB</strong>

                        </div>

                        <div class="appointment-slot-state">

                            <span class="slot-status"
                                  data-status="unknown"
                                  data-slot-status>

                                Belum terverifikasi

                            </span>

                        </div>

                        <div class="form-check form-switch
                                    appointment-switch">

                            <input type="checkbox"
                                   class="form-check-input slot-toggle"
                                   role="switch"
                                   id="slot-{{ $index }}"
                                   aria-label="Ketersediaan sesi {{ $time }} WIB"
                                   disabled>

                            <label class="visually-hidden"
                                   for="slot-{{ $index }}">

                                Ketersediaan sesi {{ $time }} WIB

                            </label>

                        </div>

                    </div>

                @endforeach

            </div>

            <div class="appointment-slot-note">

                <strong>Informasi ketersediaan:</strong>

                <p>
                    Sesi yang dinonaktifkan tidak dapat dipilih
                    warga. Sesi yang sudah memiliki reservasi
                    tidak dapat dinonaktifkan langsung.
                </p>

                @if($isLocal)

                    <p>
                        Pengaturan pada halaman ini hanya merupakan
                        preview lokal dan akan kembali ke kondisi
                        awal setelah halaman dimuat ulang.
                    </p>

                @endif

            </div>

        </section>

        {{-- PERMINTAAN PENJADWALAN ULANG --}}
        <section class="review-card">

            <div class="appointment-section-header">

                <h2>Permintaan Penjadwalan Ulang</h2>

                @if($isLocal)

                    <span class="appointment-request-count"
                          id="request-count">

                        1 Pengajuan (Demo)

                    </span>

                @endif

            </div>

            <p class="appointment-description">
                Tinjau permintaan perubahan jadwal konsultasi
                yang diajukan oleh warga.
            </p>

            @if($isLocal)

                <div class="reschedule-card">

                    <div class="reschedule-header">

                        <div>

                            <h3>Pasien Demo B</h3>

                            <small>Kios Mitra — Data Simulasi</small>

                        </div>

                        <span class="slot-status"
                              id="reschedule-status"
                              data-status="pending">

                            Menunggu Peninjauan

                        </span>

                    </div>

                    <div class="reschedule-date-grid">

                        {{-- Jadwal sebelumnya --}}
                        <div class="reschedule-date old-schedule">

                            <span>JADWAL SEBELUMNYA</span>

                            <strong id="old-schedule-date">
                                {{ $today }}
                            </strong>

                            <p>14.00 – 14.30 WIB</p>

                        </div>

                        {{-- Ikon panah --}}
                        <div class="reschedule-arrow"
                             aria-hidden="true">

                            →

                        </div>

                        {{-- Jadwal pengganti --}}
                        <div class="reschedule-date new-schedule">

                            <span>JADWAL PENGGANTI</span>

                            <strong id="new-schedule-date">
                                {{ $tomorrow }}
                            </strong>

                            <p>14.00 – 14.30 WIB</p>

                        </div>

                    </div>

                    <div class="reschedule-reason">

                        <span>ALASAN PENJADWALAN ULANG</span>

                        <p>
                            Contoh pengajuan karena sesi konsultasi
                            sebelumnya tidak dapat dilaksanakan.
                        </p>

                    </div>

                    <p id="reschedule-message"
                       class="reschedule-message"
                       role="status">

                        Memeriksa ketersediaan jadwal pengganti
                        pada preview.

                    </p>

                    <div class="reschedule-actions">

                        <button type="button"
                                id="view-replacement-date"
                                class="review-btn review-btn-light">

                            Lihat Ketersediaan

                        </button>

                        <button type="button"
                                id="approve-reschedule"
                                class="review-btn review-btn-primary"
                                disabled>

                            Simulasikan Konfirmasi

                        </button>

                    </div>

                </div>

            @else

                <div class="appointment-empty">
                    Data pengajuan penjadwalan ulang belum tersedia.
                </div>

            @endif

        </section>

        {{-- DAFTAR RESERVASI --}}
        <section class="review-card">

            <div class="appointment-section-header">

                <h2>Daftar Reservasi Konsultasi</h2>

                <span class="appointment-date-badge"
                      id="reservation-date">

                    {{ $today }}

                </span>

            </div>

            <p class="appointment-description">
                Daftar reservasi konsultasi berdasarkan
                tanggal pelayanan yang dipilih.
            </p>

            @if($isLocal)

                <div class="appointment-reservation-list">

                    {{-- Contoh reservasi pertama --}}
                    <article class="reservation-card"
                             id="reservation-a"
                             hidden>

                        <div class="reservation-time">

                            <span>JADWAL</span>

                            <strong>13.00 – 13.30 WIB</strong>

                        </div>

                        <div class="reservation-patient">

                            <span>PASIEN</span>

                            <strong>Pasien Demo A</strong>

                            <small>Kios Mitra — Simulasi</small>

                        </div>

                        <div class="reservation-status">

                            <span class="slot-status"
                                  data-status="confirmed">

                                Terkonfirmasi

                            </span>

                        </div>

                        <div class="reservation-action">

                            <a href="{{ route('dokter.telemedicine.session') }}"
                               class="review-btn review-btn-primary">

                                Preview Konsultasi

                            </a>

                        </div>

                    </article>

                    {{-- Contoh reservasi yang dijadwalkan ulang --}}
                    <article class="reservation-card"
                             id="reservation-b"
                             hidden>

                        <div class="reservation-time">

                            <span>JADWAL</span>

                            <strong>14.00 – 14.30 WIB</strong>

                        </div>

                        <div class="reservation-patient">

                            <span>PASIEN</span>

                            <strong>Pasien Demo B</strong>

                            <small>Kios Mitra — Simulasi</small>

                        </div>

                        <div class="reservation-status">

                            <span class="slot-status"
                                  id="reservation-b-status"
                                  data-status="pending">

                                Pengajuan Ulang

                            </span>

                        </div>

                        <div class="reservation-action">

                            <button type="button"
                                    id="reservation-b-waiting"
                                    class="review-btn review-btn-light"
                                    disabled>

                                Menunggu Jadwal Ulang

                            </button>

                            <a href="{{ route('dokter.telemedicine.session') }}"
                               id="reservation-b-preview"
                               class="review-btn review-btn-primary"
                               hidden>

                                Preview Konsultasi

                            </a>

                        </div>

                    </article>

                </div>

            @endif

            {{-- Tampilan kosong --}}
            <div class="appointment-empty"
                 id="reservation-empty">

                <svg width="38"
                     height="38"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.5"
                     aria-hidden="true">

                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                    <path d="M16 3v4M8 3v4M3 10h18"/>

                </svg>

                <strong>Data Reservasi</strong>

                <p>

                    @if($isLocal)

                        Belum ada reservasi contoh pada tanggal ini.

                    @else

                        Data reservasi belum terintegrasi.

                    @endif

                </p>

            </div>

        </section>

        {{-- INFORMASI PELAYANAN --}}
        <section class="appointment-service-note">

            <h2>Informasi Pelayanan</h2>

            <p>
                Jika konsultasi tidak dapat dilaksanakan,
                warga dapat mengajukan penjadwalan ulang
                pada hari layanan lain dalam rentang
                pukul 13.00 – 16.00 WIB.
            </p>

            <p>
                Peninjauan hasil pemeriksaan tetap dapat
                dilakukan tanpa konsultasi video.
            </p>

            <p class="appointment-emergency-note">
                Penanganan kasus darurat mengikuti SOP setempat
                tanpa menunggu jadwal konsultasi online.
            </p>

        </section>

        {{-- TOMBOL NAVIGASI --}}
        <div class="review-actions">

            <a href="{{ route('dokter.dashboard') }}"
               class="review-btn review-btn-light">

                Kembali ke Dashboard

            </a>

            <a href="{{ route('dokter.queue.index') }}"
               class="review-btn review-btn-primary">

                Tinjau Antrean Kasus

            </a>

        </div>

    </div>

    {{-- LOGO POJOK KIRI BAWAH --}}
    <div class="doctor-bottom-section review-bottom-section">

        <div class="doctor-bottom-brand">

            <img src="{{ asset('images/dokter/logo-sehati.png') }}"
                 alt="Logo SEHATI"
                 class="doctor-footer-logo">

        </div>

    </div>

</div>

{{-- INTERAKSI PREVIEW LOKAL --}}
@if($isLocal)

<script>

(() => {

    const page = document.getElementById('appointment-page');

    const today = page.dataset.today;
    const tomorrow = page.dataset.tomorrow;

    const dateInput = document.getElementById('appointment-date');

    const slotRows = page.querySelectorAll('[data-slot]');

    const availableCount = document.getElementById('available-count');

    /*
     * Data sintetis untuk preview.
     * true  = sesi diaktifkan
     * false = sesi dinonaktifkan
     *
     * Tidak dikirim ke API atau database.
     */

    const availabilityByDate = new Map([
        [today, [true, true, false, true, false, true]],
        [tomorrow, [true, true, true, false, true, true]]
    ]);

    let rescheduleApproved = false;

    const reservationA =
        document.getElementById('reservation-a');

    const reservationB =
        document.getElementById('reservation-b');

    const reservationEmpty =
        document.getElementById('reservation-empty');

    const reservationBStatus =
        document.getElementById('reservation-b-status');

    const reservationBWaiting =
        document.getElementById('reservation-b-waiting');

    const reservationBPreview =
        document.getElementById('reservation-b-preview');

    const rescheduleStatus =
        document.getElementById('reschedule-status');

    const rescheduleMessage =
        document.getElementById('reschedule-message');

    const approveButton =
        document.getElementById('approve-reschedule');

    /*
     * Format tanggal Indonesia.
     */

    function formatDate(date) {

        return new Intl.DateTimeFormat('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            timeZone: 'UTC'
        }).format(new Date(date + 'T00:00:00Z'));

    }

    /*
     * Setiap tanggal memiliki pengaturan tersendiri.
     * Tanggal yang belum diatur dimulai dari enam
     * sesi nonaktif pada preview.
     */

    function getSlots(date) {

        if (!availabilityByDate.has(date)) {

            availabilityByDate.set(
                date,
                Array(6).fill(false)
            );

        }

        return availabilityByDate.get(date);

    }

    /*
     * Slot yang memiliki reservasi dikunci.
     */

    function getBookingStatus(date, index) {

        // Pasien Demo A
        if (date === today && index === 0) {

            return 'booked';

        }

        // Pasien Demo B sebelum penjadwalan ulang
        if (
            !rescheduleApproved &&
            date === today &&
            index === 2
        ) {

            return 'reschedule';

        }

        // Pasien Demo B setelah penjadwalan ulang
        if (
            rescheduleApproved &&
            date === tomorrow &&
            index === 2
        ) {

            return 'booked';

        }

        return null;

    }

    /*
     * Menampilkan status setiap slot.
     */

    function renderSlots() {

        const selectedDate = dateInput.value;

        const slots = getSlots(selectedDate);

        let totalAvailable = 0;

        slotRows.forEach((row) => {

            const index = Number(row.dataset.slot);

            const toggle = row.querySelector('.slot-toggle');

            const status = row.querySelector('[data-slot-status]');

            const bookingStatus = getBookingStatus(
                selectedDate,
                index
            );

            toggle.checked = slots[index];

            toggle.disabled = bookingStatus !== null;

            if (bookingStatus === 'booked') {

                status.textContent = 'Terpesan';
                status.dataset.status = 'booked';

            } else if (bookingStatus === 'reschedule') {

                status.textContent = 'Pengajuan Ulang';
                status.dataset.status = 'pending';

            } else if (slots[index]) {

                status.textContent = 'Tersedia';
                status.dataset.status = 'available';

                totalAvailable++;

            } else {

                status.textContent = 'Tidak Tersedia';
                status.dataset.status = 'unavailable';

            }

        });

        availableCount.textContent =
            totalAvailable + ' / 6';

    }

    /*
     * Menampilkan reservasi sesuai tanggal pilihan.
     */

    function renderReservations() {

        const selectedDate = dateInput.value;

        const showA = selectedDate === today;

        const bookingBDate = rescheduleApproved
            ? tomorrow
            : today;

        const showB = selectedDate === bookingBDate;

        reservationA.hidden = !showA;

        reservationB.hidden = !showB;

        reservationEmpty.hidden = showA || showB;

        document.getElementById(
            'reservation-date'
        ).textContent = formatDate(selectedDate);

        if (rescheduleApproved) {

            reservationBStatus.textContent = 'Terkonfirmasi';

            reservationBStatus.dataset.status = 'confirmed';

            reservationBWaiting.hidden = true;

            reservationBPreview.hidden = false;

        } else {

            reservationBStatus.textContent = 'Pengajuan Ulang';

            reservationBStatus.dataset.status = 'pending';

            reservationBWaiting.hidden = false;

            reservationBPreview.hidden = true;

        }

    }

    /*
     * Memeriksa jadwal pengganti pada data preview.
     */

    function replacementAvailable() {

        return getSlots(tomorrow)[2] &&
               getBookingStatus(tomorrow, 2) === null;

    }

    function renderReschedule() {

        document.getElementById(
            'old-schedule-date'
        ).textContent = formatDate(today);

        document.getElementById(
            'new-schedule-date'
        ).textContent = formatDate(tomorrow);

        const requestCount =
            document.getElementById('request-count');

        if (rescheduleApproved) {

            rescheduleStatus.textContent =
                'Dijadwalkan Ulang (Demo)';

            rescheduleStatus.dataset.status = 'confirmed';

            rescheduleMessage.textContent =
                'Simulasi berhasil. Reservasi contoh berpindah ' +
                'ke tanggal pengganti. Tidak ada perubahan database.';

            requestCount.textContent = '0 Pengajuan (Demo)';

            approveButton.textContent =
                'Dikonfirmasi (Simulasi)';

            approveButton.disabled = true;

        } else if (replacementAvailable()) {

            rescheduleStatus.textContent =
                'Menunggu Peninjauan';

            rescheduleStatus.dataset.status = 'pending';

            rescheduleMessage.textContent =
                'Slot pengganti tersedia pada data preview.';

            approveButton.textContent =
                'Simulasikan Konfirmasi';

            approveButton.disabled = false;

        } else {

            rescheduleStatus.textContent =
                'Jadwal Pengganti Belum Tersedia';

            rescheduleStatus.dataset.status = 'pending';

            rescheduleMessage.textContent =
                'Slot pengganti tidak tersedia. ' +
                'Warga perlu memilih jadwal pengganti lain ' +
                'atau dokter dapat membuka sesi tersebut.';

            approveButton.textContent =
                'Slot Tidak Tersedia';

            approveButton.disabled = true;

        }

    }

    /*
     * Memperbarui seluruh bagian halaman.
     */

    function renderPage() {

        if (!dateInput.value || !dateInput.validity.valid) {

            dateInput.value = today;

        }

        renderSlots();

        renderReservations();

        renderReschedule();

    }

    /*
     * Event pemilihan tanggal.
     */

    dateInput.addEventListener('change', renderPage);

    /*
     * Event perubahan toggle setiap slot.
     */

    slotRows.forEach((row) => {

        const toggle = row.querySelector('.slot-toggle');

        toggle.addEventListener('change', () => {

            const index = Number(row.dataset.slot);

            const selectedDate = dateInput.value;

            if (getBookingStatus(selectedDate, index)) {

                renderPage();

                return;

            }

            getSlots(selectedDate)[index] = toggle.checked;

            renderPage();

        });

    });

    /*
     * Melihat tanggal pengganti yang diajukan.
     */

    document.getElementById(
        'view-replacement-date'
    ).addEventListener('click', () => {

        dateInput.value = tomorrow;

        renderPage();

        dateInput.focus();

        dateInput.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

    });

    /*
     * Simulasi konfirmasi penjadwalan ulang.
     * Bukan persetujuan reservasi aktual.
     */

    approveButton.addEventListener('click', () => {

        if (
            rescheduleApproved ||
            !replacementAvailable()
        ) {

            renderPage();

            return;

        }

        rescheduleApproved = true;

        // Slot sebelumnya tetap nonaktif.
        getSlots(today)[2] = false;

        // Jadwal baru menjadi terpesan.
        getSlots(tomorrow)[2] = true;

        renderPage();

    });

    /*
     * Inisialisasi preview.
     */

    renderPage();

})();

</script>

@endif

@endsection
