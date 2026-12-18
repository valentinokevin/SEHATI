
{{-- REQ-K01: Aktivasi Sesi Kader --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')
<section class="container my-3">
    <form class="bg-white rounded-4 p-3 border" data-consultation-handover>
        <h2 class="h6">Serah terima skrining untuk konsultasi</h2>
        <label for="handover-appointment">ID reservasi</label>
        <input id="handover-appointment" name="appointment" required pattern="[0-9a-fA-F-]{36}" class="form-control mb-2">
        <label for="consultation-action">Tindakan reservasi</label>
        <select id="consultation-action" name="action" class="form-select mb-2">
            <option value="RELEASE_SCREENING">Serahkan skrining</option>
            <option value="CANCEL">Batalkan reservasi</option>
            <option value="NO_SHOW">Tandai tidak hadir</option>
        </select>
        <label for="consultation-cancel-reason">Alasan pembatalan</label>
        <input id="consultation-cancel-reason" name="reason" maxlength="255" class="form-control mb-2">
        <button type="submit" class="btn btn-outline-primary">Kirim tindakan</button>
        <p role="status" class="mt-2 mb-0"></p>
    </form>
</section>

<x-screening-form step="authorize" title="Pasangkan pendaftaran warga">
    <x-screening-input name="pairing_id" label="ID pasangan" />
    <x-screening-input name="kiosk_id" label="ID kios" type="number" />
    <x-screening-input name="subject_ref" label="Kode warga sintetis" />
    <button type="submit" class="btn sehati-btn-primary">Buat kode pasangan</button>
</x-screening-form>

@include('kader.partials.base-styles')
@include('kader.partials.activation-styles')

@php
    $isLocal = app()->environment('local');

    $kader = auth()->user();

    $today = now('Asia/Jakarta')
        ->locale('id')
        ->translatedFormat('l, d F Y');

    /*
     * Daftar komponen diagnostik untuk tampilan.
     * Bukan hasil pemeriksaan perangkat aktual.
     */

    $devices = [
        [
            'icon' => 'heart',
            'name' => 'Tensimeter Lengan Atas',
            'description' => 'Manset tekanan darah',
        ],
        [
            'icon' => 'pulse',
            'name' => 'Pulse Oximeter',
            'description' => 'Sensor SpO₂ & detak jantung',
        ],
        [
            'icon' => 'temperature',
            'name' => 'Termometer Inframerah',
            'description' => 'Pengukuran suhu non-kontak',
        ],
        [
            'icon' => 'scale',
            'name' => 'Timbangan & Tinggi Badan',
            'description' => 'Pengukuran berat dan tinggi badan',
        ],
        [
            'icon' => 'camera',
            'name' => 'Kamera & Mikrofon Bilik Kios',
            'description' => 'Fasilitasi konsultasi telemedicine',
        ],
    ];

@endphp

<div class="kader-page kader-activation"
     id="kader-activation-page">

    @include('kader.partials.navbar')

    <div class="kader-content">

        {{-- =====================================
             BANNER AKTIVASI KIOS
             ===================================== --}}

        <header class="activation-banner">

            <div class="activation-banner-main">

                <div class="activation-banner-icon">

                    <svg width="36"
                         height="36"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.6"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M20 4.8a4.5 4.5 0 0 0-6.4 0L12 6.4l-1.6-1.6A4.5 4.5 0 0 0 4 11.2l8 7.8 8-7.8a4.5 4.5 0 0 0 0-6.4Z"/>

                    </svg>

                </div>

                <div class="activation-banner-text">

                    <span class="activation-kiosk-status">

                        <span class="activation-status-dot"></span>

                        Kios Anjungan (Simulasi)

                    </span>

                    <h1>
                        Aktivasi Sesi Kios Sebagai
                        Pendamping Kios
                    </h1>

                    <p>
                        Verifikasi identitas kader posyandu
                        yang bertugas hari ini untuk
                        mendampingi warga dan memastikan
                        seluruh sensor IoT siap digunakan.
                    </p>

                </div>

            </div>

            <div class="activation-banner-side">

                <div class="activation-date">

                    <div class="activation-date-icon">

                        <svg width="24"
                             height="24"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <rect x="3" y="5"
                                  width="18" height="16"
                                  rx="2"/>

                            <path d="M16 3v4M8 3v4M3 10h18"/>

                            <path d="m8 15 3 3 5-5"/>

                        </svg>

                    </div>

                    <div>

                        <span>JADWAL HARI INI</span>

                        <strong>{{ $today }}</strong>

                    </div>

                </div>

                <img
                    src="{{ asset('images/kader/logo-sehati.png') }}"
                    alt="Logo SEHATI"
                    class="activation-banner-logo">

            </div>

        </header>

        {{-- INFORMASI INTEGRASI --}}

        <div class="kader-integration-note" role="status">

            Akun kader menggunakan autentikasi Laravel.
            Keypad PIN pada halaman ini hanya merupakan
            preview lokal, bukan verifikasi identitas.
            Status kios dan sensor belum terhubung
            dengan perangkat aktual.

        </div>

        {{-- =====================================
             MAIN GRID
             ===================================== --}}

        <div class="activation-main-grid">

            {{-- =================================
                 KOLOM KIRI: IDENTITAS KADER
                 ================================= --}}

            <section class="kader-card activation-identity-card">

                <div class="kader-card-header">

                    <div class="kader-card-icon">

                        <svg width="23"
                             height="23"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <rect x="3" y="5"
                                  width="18" height="16"
                                  rx="2"/>

                            <circle cx="9" cy="11" r="2"/>

                            <path d="M6 17v-1a3 3 0 0 1 6 0v1M15 11h3M15 15h3M9 5V3h6v2"/>

                        </svg>

                    </div>

                    <div>

                        <h2 class="kader-section-title">
                            Identitas Kader Bertugas
                        </h2>

                        <p class="kader-section-description">
                            Informasi akun dan autentikasi
                            presensi tugas harian.
                        </p>

                    </div>

                </div>

                {{-- PROFILE KADER --}}

                <div class="activation-profile">

                    <div class="activation-avatar">

                        <svg width="35"
                             height="35"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.6"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <circle cx="12" cy="7" r="4"/>

                            <path d="M4 22v-3a8 8 0 0 1 16 0v3"/>

                        </svg>

                    </div>

                    <div class="activation-profile-info">

                        <strong>
                            {{ $kader?->name ?? 'Kader SEHATI' }}
                        </strong>

                        <span>
                            {{ $kader?->email ?? 'Email belum tersedia' }}
                        </span>

                        <span class="activation-shift">
                            Periksa jadwal melalui panel operasional
                        </span>

                    </div>

                    {{-- GANTI AKUN --}}

                    <form method="POST"
                          action="{{ route('logout') }}"
                          id="kader-switch-account-form">

                        @csrf

                        <button type="button"
                                id="kader-switch-account"
                                class="activation-switch-btn">

                            <svg width="16"
                                 height="16"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true">

                                <path d="M3 7h18l-4-4M21 17H3l4 4M3 7l4-4M21 17l-4 4"/>

                            </svg>

                            Ganti Akun

                        </button>

                    </form>

                </div>

                {{-- PIN PREVIEW --}}

                <div class="activation-pin-section">

                    <div class="activation-pin-header">

                        <label>
                            Masukkan 6-Digit PIN Kader
                        </label>

                        <span>
                            Preview keypad
                        </span>

                    </div>

                    <p class="activation-pin-note"
                       id="kader-pin-instruction">

                        Gunakan angka contoh untuk menguji
                        keypad. Jangan masukkan PIN
                        atau kata sandi asli.

                    </p>

                    {{-- INDIKATOR PIN --}}

                    <div class="activation-pin-display"
                         id="kader-pin-display"
                         role="status"
                         aria-label="0 dari 6 digit terisi">

                        @for($i = 0; $i < 6; $i++)

                            <span class="activation-pin-dot"
                                  aria-hidden="true"></span>

                        @endfor

                    </div>

                    {{-- KEYPAD NUMERIK --}}

                    <fieldset class="activation-keypad-fieldset"
                              @disabled(!$isLocal)>

                        <legend class="visually-hidden">
                            Keypad simulasi PIN kader
                        </legend>

                        <div class="activation-keypad"
                             id="kader-keypad">

                            @for($number = 1; $number <= 9; $number++)

                                <button
                                    type="button"
                                    class="activation-key"
                                    data-pin-digit="{{ $number }}">

                                    {{ $number }}

                                </button>

                            @endfor

                            {{-- HAPUS SEMUA --}}

                            <button
                                type="button"
                                class="activation-key activation-key-action"
                                id="kader-pin-clear">

                                Hapus

                            </button>

                            {{-- ANGKA NOL --}}

                            <button
                                type="button"
                                class="activation-key"
                                data-pin-digit="0">

                                0

                            </button>

                            {{-- BACKSPACE --}}

                            <button
                                type="button"
                                class="activation-key activation-key-action"
                                id="kader-pin-backspace"
                                aria-label="Hapus digit terakhir">

                                <svg width="24"
                                     height="24"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.8"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    <path d="M8 5h13v14H8l-6-7Z"/>

                                    <path d="m12 9 6 6m0-6-6 6"/>

                                </svg>

                            </button>

                        </div>

                    </fieldset>

                    <p class="activation-pin-feedback"
                       id="kader-pin-feedback"
                       role="status">

                        0 dari 6 digit terisi.

                    </p>

                </div>

            </section>

            {{-- =================================
                 KOLOM KANAN: DIAGNOSTIK IOT
                 ================================= --}}

            <section class="kader-card activation-diagnostic-card">

                <div class="activation-diagnostic-header">

                    <div>

                        <h2 class="kader-section-title">

                            <svg width="22"
                                 height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 aria-hidden="true">

                                <circle cx="12" cy="12" r="2"/>

                                <path d="M8.5 8.5a5 5 0 0 0 0 7M15.5 8.5a5 5 0 0 1 0 7M5 5a10 10 0 0 0 0 14M19 5a10 10 0 0 1 0 14"/>

                            </svg>

                            Diagnostik Sensor IoT

                        </h2>

                        <p class="kader-section-description">

                            Pemeriksaan koneksi dan
                            kesiapan perangkat kios.

                        </p>

                    </div>

                    <span class="activation-diagnostic-count">

                        Preview perangkat

                    </span>

                </div>

                {{-- DAFTAR PERANGKAT --}}

                <div class="activation-device-list">

                    @foreach($devices as $device)

                        <div class="activation-device">

                            <div class="activation-device-icon">

                                <svg width="22"
                                     height="22"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    @switch($device['icon'])

                                        @case('heart')

                                            <path d="M20 5a4.5 4.5 0 0 0-6.4 0L12 6.6 10.4 5A4.5 4.5 0 0 0 4 11.4l8 8 8-8A4.5 4.5 0 0 0 20 5Z"/>

                                            <path d="M3 12h5l2-3 3 6 2-3h6"/>

                                            @break

                                        @case('pulse')

                                            <rect x="2" y="4"
                                                  width="20"
                                                  height="16"
                                                  rx="3"/>

                                            <path d="M3 12h5l2-5 4 10 2-5h5"/>

                                            @break

                                        @case('temperature')

                                            <path d="M9 14V5a3 3 0 0 1 6 0v9a5 5 0 1 1-6 0Z"/>

                                            <path d="M12 9v8"/>

                                            @break

                                        @case('scale')

                                            <rect x="3" y="4"
                                                  width="18"
                                                  height="16"
                                                  rx="3"/>

                                            <path d="M8 9a4 4 0 0 1 8 0M12 9l2-2"/>

                                            @break

                                        @case('camera')

                                            <rect x="2" y="5"
                                                  width="14"
                                                  height="14"
                                                  rx="2"/>

                                            <path d="m16 10 6-4v12l-6-4"/>

                                            @break

                                    @endswitch

                                </svg>

                            </div>

                            <div class="activation-device-info">

                                <strong>
                                    {{ $device['name'] }}
                                </strong>

                                <span>
                                    {{ $device['description'] }}
                                </span>

                            </div>

                            <div class="activation-device-status">

                                <span class="activation-device-badge">
                                    Belum dicek
                                </span>

                                <small>
                                    Belum terhubung
                                </small>

                            </div>

                        </div>

                    @endforeach

                </div>

                {{-- JARINGAN RME --}}

                <div class="activation-network-card">

                    <div class="activation-network-header">

                        <div>

                            <svg width="20"
                                 height="20"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 aria-hidden="true">

                                <path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M9 16a5 5 0 0 1 6 0"/>

                                <circle cx="12" cy="20" r="1"/>

                            </svg>

                            Jaringan RME (Demo)

                        </div>

                        <span>Belum diverifikasi</span>

                    </div>

                    <div class="activation-network-body">

                        <strong>Demo</strong>

                        <span>
                            Status koneksi belum tersedia
                        </span>

                    </div>

                </div>

                <p class="activation-diagnostic-note">

                    Kesiapan perangkat dan jaringan
                    merupakan status yang berbeda.
                    Aktivasi hanya dapat dilakukan setelah
                    persyaratan operasional dari backend
                    terpenuhi.

                </p>

            </section>

        </div>

    </div>

    {{-- =====================================
         LOGO & AKTIVASI SESI
         ===================================== --}}


    <section class="kader-card mb-4" data-kiosk-operations>
        <h2 class="kader-section-title">Operasional Kios SEHATI</h2>
        <p>Lingkungan akademik. Gunakan akun dan data sintetis saja.</p>

        <div class="mb-3">
            <label for="operational-kiosk-id" class="form-label">
                ID kios sesuai penugasan
            </label>
            <input id="operational-kiosk-id" name="kiosk_id"
                   type="number" min="1" step="1"
                   class="form-control" required>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <button type="button" class="btn btn-outline-primary"
                    data-kiosk-refresh>Muat Status Kios</button>
            <button type="button" class="btn btn-primary"
                    data-kiosk-activate disabled>Aktifkan Kios</button>
            <button type="button" class="btn btn-outline-danger"
                    data-kiosk-close disabled>Tutup Kios</button>
        </div>

        <p data-kiosk-details>Muat status kios terlebih dahulu.</p>

        <h3 class="h6">Perangkat terdaftar di backend</h3>
        <ul data-kiosk-devices></ul>
        <p class="small text-muted">
            Status tercatat bukan bukti koneksi sensor fisik secara langsung.
        </p>

        <hr>

        <h3 class="h5">Serah Terima Identifikasi Warga</h3>
        <p>Untuk Warga yang sudah memiliki akun.</p>

        <form method="POST" data-kiosk-reservation-form>
            <div class="mb-3">
                <label for="participant-user-id" class="form-label">
                    ID akun Warga sintetis
                </label>
                <input id="participant-user-id"
                       name="participant_user_id"
                       type="number" min="1" step="1"
                       class="form-control" required>
            </div>

            <div class="mb-3">
                <label for="identity-subject-ref" class="form-label">
                    Kode subjek sintetis
                </label>
                <input id="identity-subject-ref" name="subject_ref"
                       type="text" maxlength="64"
                       autocomplete="off" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary"
                    data-kiosk-reserve disabled>
                Buat Konteks Identifikasi
            </button>
        </form>

        <div data-kiosk-handoff hidden class="border rounded p-3 mt-3">
            <h3 class="h6">Kode serah terima sementara</h3>
            <p>ID konteks: <code data-handoff-context
                class="text-break"></code></p>
            <p>Kode serah terima: <code data-handoff-token
                class="text-break"></code></p>
            <p>Kedaluwarsa: <span data-handoff-expiry></span></p>
            <p class="small">
                Jangan simpan atau bagikan kode kepada pihak lain.
            </p>
            <button type="button" class="btn btn-outline-danger"
                    data-kiosk-cancel disabled>Batalkan Konteks</button>
        </div>

        <p role="status" aria-live="polite"
           data-kiosk-status class="mt-3"></p>
    </section>

<div class="kader-bottom-section">

        <img
            src="{{ asset('images/kader/logo-sehati.png') }}"
            alt="Logo SEHATI"
            class="kader-footer-logo">

        <div class="activation-submit-group">

            <button
                type="button"
                class="kader-btn kader-btn-primary activation-submit-btn"
                disabled>

                Aktivasi tersedia melalui panel operasional

                <svg width="20"
                     height="20"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <path d="M4 12h16m-6-6 6 6-6 6"/>

                </svg>

            </button>

            <small>
                Gunakan panel Operasional Kios SEHATI untuk aktivasi dan serah terima.
            </small>

        </div>

    </div>

    <div class="kader-footer-text">

        © 2026 SEHATI — Smart Telehealth Kiosk
        Berbasis IoT untuk Skrining Kesehatan Mandiri
        di Posyandu Pedesaan

    </div>

</div>

{{-- =========================================
     JAVASCRIPT
     ========================================= --}}

<script>

(() => {

    /*
     * Ganti akun menggunakan route logout
     * Laravel yang telah tersedia.
     */

    const switchAccount =
        document.getElementById('kader-switch-account');

    const switchAccountForm =
        document.getElementById('kader-switch-account-form');

    switchAccount.addEventListener('click', () => {

        const confirmed = window.confirm(
            'Apakah Anda yakin ingin keluar ' +
            'dan mengganti akun kader?'
        );

        if (confirmed) {

            switchAccountForm.requestSubmit();

        }

    });

})();

</script>

@if($isLocal)

<script>

(() => {

    /*
     * Keypad preview hanya menghitung jumlah digit.
     * Tidak menyimpan nilai PIN, kredensial,
     * maupun mengirimkan data ke backend.
     */

    let digitCount = 0;

    const maxDigits = 6;

    const keypad =
        document.getElementById('kader-keypad');

    const pinDisplay =
        document.getElementById('kader-pin-display');

    const pinDots =
        pinDisplay.querySelectorAll('.activation-pin-dot');

    const feedback =
        document.getElementById('kader-pin-feedback');

    const clearButton =
        document.getElementById('kader-pin-clear');

    const backspaceButton =
        document.getElementById('kader-pin-backspace');

    /*
     * Update indikator PIN.
     */

    function renderPin() {

        pinDots.forEach((dot, index) => {

            dot.classList.toggle(
                'is-filled',
                index < digitCount
            );

        });

        pinDisplay.setAttribute(
            'aria-label',
            `${digitCount} dari ${maxDigits} digit terisi`
        );

        if (digitCount === maxDigits) {

            feedback.textContent =
                '6 digit terisi. Preview keypad lengkap. ' +
                'PIN belum diverifikasi.';

            feedback.classList.add('is-complete');

        } else {

            feedback.textContent =
                `${digitCount} dari ${maxDigits} digit terisi.`;

            feedback.classList.remove('is-complete');

        }

    }

    /*
     * Menambahkan satu indikator digit.
     */

    function addDigit() {

        if (digitCount >= maxDigits) {

            return;

        }

        digitCount++;

        renderPin();

    }

    /*
     * Menghapus digit terakhir.
     */

    function removeDigit() {

        if (digitCount > 0) {

            digitCount--;

        }

        renderPin();

    }

    /*
     * Menghapus seluruh digit.
     */

    function clearPin() {

        digitCount = 0;

        renderPin();

    }

    /*
     * Tombol angka.
     */

    keypad.querySelectorAll('[data-pin-digit]')
        .forEach(button => {

            button.addEventListener(
                'click',
                addDigit
            );

        });

    clearButton.addEventListener(
        'click',
        clearPin
    );

    backspaceButton.addEventListener(
        'click',
        removeDigit
    );

    /*
     * Dukungan keyboard ketika fokus
     * berada di dalam keypad.
     */

    keypad.addEventListener('keydown', event => {

        if (
            event.ctrlKey ||
            event.altKey ||
            event.metaKey
        ) {

            return;

        }

        if (/^[0-9]$/.test(event.key)) {

            event.preventDefault();

            addDigit();

        } else if (event.key === 'Backspace') {

            event.preventDefault();

            removeDigit();

        } else if (
            event.key === 'Delete' ||
            event.key === 'Escape'
        ) {

            event.preventDefault();

            clearPin();

        }

    });

    /*
     * Reset ketika meninggalkan halaman.
     */

    window.addEventListener(
        'pagehide',
        clearPin
    );

    renderPin();

})();

</script>

@endif

@endsection
