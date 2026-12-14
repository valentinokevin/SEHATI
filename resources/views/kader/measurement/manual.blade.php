
{{-- REQ-K05: Input Pengukuran Manual --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('kader.partials.base-styles')
@include('kader.partials.manual-styles')

@php
    $isLocal = app()->environment('local');

    $kader = auth()->user();

    $parameters = [
        'blood_pressure' => 'Tekanan Darah',
        'spo2' => 'Saturasi Oksigen (SpO₂)',
        'pulse' => 'Denyut Nadi',
        'temperature' => 'Suhu Tubuh',
        'weight' => 'Berat Badan',
        'height' => 'Tinggi Badan',
    ];
@endphp

<div class="kader-page kader-manual">

    @include('kader.partials.navbar')

    <div class="kader-content manual-content">

        {{-- =====================================
             HEADER HALAMAN
             ===================================== --}}

        <header class="manual-header">

            <div class="manual-breadcrumb">

                SEHATI / PORTAL KADER

            </div>

            <h1>Input Pengukuran Manual</h1>

            <p>

                Hanya kader terverifikasi yang dapat
                memasukkan hasil dari alat pemeriksaan
                terpisah.

            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}

        <div class="kader-integration-note" role="status">

            Formulir pengukuran manual masih dalam tahap
            preview. Gunakan data sintetis untuk
            demonstrasi. Identitas kunjungan dan
            penyimpanan hasil belum terintegrasi
            dengan backend.

        </div>

        {{-- =====================================
             INFORMASI PETUGAS
             ===================================== --}}

        <div class="manual-officer-card">

            <div class="manual-officer-icon">

                <svg width="28"
                     height="28"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <circle cx="12" cy="7" r="4"/>

                    <path d="M4 22v-3a8 8 0 0 1 16 0v3"/>

                </svg>

            </div>

            <div class="manual-officer-info">

                <span>PETUGAS PENGUKURAN</span>

                <strong>

                    {{ $kader?->name ?? 'Kader SEHATI' }}

                </strong>

                <small>

                    Kios dan kunjungan belum terverifikasi

                </small>

            </div>

            <span class="manual-source-badge">

                INPUT MANUAL

            </span>

        </div>

        {{-- =====================================
             FORMULIR PENGUKURAN MANUAL
             ===================================== --}}

        <section class="manual-form-card">

            <div class="manual-card-heading">

                <div class="manual-card-icon">

                    <svg width="25"
                         height="25"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <rect x="4"
                              y="4"
                              width="16"
                              height="18"
                              rx="2"/>

                        <path d="M9 4V2h6v2M8 10h8M8 14h8M8 18h4"/>

                    </svg>

                </div>

                <h2>Informasi / Formulir</h2>

            </div>

            <fieldset class="manual-fieldset"
                      @disabled(!$isLocal)>

                <legend class="visually-hidden">

                    Formulir pengukuran manual kader

                </legend>

                <div class="manual-form-grid">

                    {{-- PARAMETER --}}

                    <div class="manual-form-group">

                        <label for="manual-parameter">

                            PARAMETER

                            <span class="manual-required">*</span>

                        </label>

                        <select
                            id="manual-parameter"
                            class="form-select manual-input">

                            <option value="">
                                Pilih parameter pemeriksaan
                            </option>

                            @foreach($parameters as $key => $label)

                                <option value="{{ $key }}"
                                    @selected($key === 'blood_pressure')>

                                    {{ $label }}

                                </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- HASIL DAN SATUAN --}}

                    <div class="manual-form-group">

                        <label id="manual-result-label">

                            HASIL &amp; SATUAN

                            <span class="manual-required">*</span>

                        </label>

                        {{-- TEKANAN DARAH --}}

                        <div id="manual-blood-pressure">

                            <div class="manual-pressure-inputs">

                                <div>

                                    <label
                                        for="manual-systolic"
                                        class="manual-small-label">

                                        Sistolik

                                    </label>

                                    <input
                                        type="number"
                                        id="manual-systolic"
                                        class="form-control manual-input"
                                        placeholder="148"
                                        min="1"
                                        step="1"
                                        inputmode="numeric"
                                        autocomplete="off">

                                </div>

                                <span class="manual-pressure-divider">
                                    /
                                </span>

                                <div>

                                    <label
                                        for="manual-diastolic"
                                        class="manual-small-label">

                                        Diastolik

                                    </label>

                                    <input
                                        type="number"
                                        id="manual-diastolic"
                                        class="form-control manual-input"
                                        placeholder="95"
                                        min="1"
                                        step="1"
                                        inputmode="numeric"
                                        autocomplete="off">

                                </div>

                            </div>

                            <span class="manual-unit-caption">

                                mmHg

                            </span>

                        </div>

                        {{-- PARAMETER SATU NILAI --}}

                        <div id="manual-single-measurement"
                             hidden>

                            <div class="manual-single-input">

                                <input
                                    type="number"
                                    id="manual-result"
                                    class="form-control manual-input"
                                    aria-labelledby="manual-result-label"
                                    placeholder="Masukkan hasil"
                                    min="0"
                                    step="any"
                                    inputmode="decimal"
                                    autocomplete="off"
                                    disabled>

                                <span id="manual-unit"
                                      class="manual-unit">

                                    —

                                </span>

                            </div>

                        </div>

                    </div>

                    {{-- METODE PENGUKURAN --}}

                    <div class="manual-form-group">

                        <label for="manual-method">

                            METODE &amp; SUMBER

                            <span class="manual-required">*</span>

                        </label>

                        <select
                            id="manual-method"
                            class="form-select manual-input">

                            <option value="">
                                Pilih alat pemeriksaan
                            </option>

                            <option value="manual_bp">
                                Tensimeter manual
                            </option>

                            <option value="digital_bp">
                                Tensimeter digital terpisah
                            </option>

                            <option value="other">
                                Alat pemeriksaan lainnya
                            </option>

                        </select>

                        <input
                            type="text"
                            id="manual-other-method"
                            class="form-control manual-input manual-other-input"
                            aria-label="Nama alat pemeriksaan lainnya"
                            placeholder="Tuliskan nama alat pemeriksaan"
                            maxlength="120"
                            autocomplete="off"
                            disabled
                            hidden>

                    </div>

                    {{-- WAKTU PEMERIKSAAN --}}

                    <div class="manual-form-group">

                        <label for="manual-time">

                            WAKTU PENGUKURAN (WIB)

                            <span class="manual-required">*</span>

                        </label>

                        <input
                            type="datetime-local"
                            id="manual-time"
                            class="form-control manual-input"
                            value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}"
                            max="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}">

                        <small class="manual-field-hint">

                            Sesuaikan dengan waktu pengukuran
                            yang sebenarnya.

                        </small>

                    </div>

                    {{-- IDENTIFIKASI ALAT --}}

                    <div class="manual-form-group manual-wide">

                        <label for="manual-device-id">

                            IDENTIFIKASI ALAT (OPSIONAL)

                        </label>

                        <input
                            type="text"
                            id="manual-device-id"
                            class="form-control manual-input"
                            maxlength="100"
                            placeholder="Contoh: Tensimeter Demo 01"
                            autocomplete="off">

                        <small class="manual-field-hint">

                            Isi jika nomor atau identifikasi
                            perangkat tersedia.

                        </small>

                    </div>

                    {{-- ALASAN INPUT MANUAL --}}

                    <div class="manual-form-group manual-wide">

                        <label for="manual-reason">

                            ALASAN INPUT MANUAL

                            <span class="manual-required">*</span>

                        </label>

                        <select
                            id="manual-reason"
                            class="form-select manual-input">

                            <option value="">
                                Pilih alasan input manual
                            </option>

                            <option value="sensor_unreadable">
                                Sensor Bluetooth tidak terbaca
                            </option>

                            <option value="disconnected">
                                Perangkat IoT tidak terhubung
                            </option>

                            <option value="invalid_result">
                                Hasil sensor gagal atau tidak valid
                            </option>

                            <option value="repeat_measurement">
                                Pengukuran ulang sesuai SOP
                            </option>

                            <option value="device_unavailable">
                                Perangkat IoT tidak tersedia
                            </option>

                            <option value="other">
                                Alasan lainnya
                            </option>

                        </select>

                        <textarea
                            id="manual-other-reason"
                            class="form-control manual-input manual-other-input"
                            aria-label="Alasan input manual lainnya"
                            rows="3"
                            maxlength="300"
                            placeholder="Jelaskan alasan input manual..."
                            disabled
                            hidden></textarea>

                    </div>

                    {{-- CATATAN TAMBAHAN --}}

                    <div class="manual-form-group manual-wide">

                        <label for="manual-notes">

                            CATATAN TAMBAHAN (OPSIONAL)

                        </label>

                        <textarea
                            id="manual-notes"
                            class="form-control manual-input"
                            rows="3"
                            maxlength="500"
                            placeholder="Tambahkan catatan mengenai proses pengukuran..."></textarea>

                        <div class="manual-character-count">

                            <span id="manual-character-count">
                                0
                            </span>

                            / 500 karakter

                        </div>

                    </div>

                </div>

            </fieldset>

            {{-- INFORMASI SUMBER DATA --}}

            <div class="manual-information-note">

                <svg width="22"
                     height="22"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     aria-hidden="true">

                    <circle cx="12" cy="12" r="9"/>

                    <path d="M12 11v6M12 7h.01"/>

                </svg>

                <p>

                    Data manual ditandai sebagai input
                    petugas (MANUAL), bukan data IoT
                    otomatis. Hasil tetap perlu validasi
                    sebelum digunakan dalam penilaian EWS.
                    Hasil pengukuran asli tidak boleh ditimpa.

                </p>

            </div>

            {{-- FEEDBACK VALIDASI --}}

            <div class="manual-validation-message"
                 id="manual-validation-message"
                 role="status"
                 hidden>

            </div>

        </section>

        {{-- =====================================
             RINGKASAN INPUT
             ===================================== --}}

        @if($isLocal)

            <section class="manual-summary-card"
                     id="manual-summary"
                     hidden>

                <h2>Ringkasan Pengukuran</h2>

                <p class="manual-summary-description">

                    Ringkasan berikut merupakan preview
                    dari data yang dimasukkan dan
                    belum tersimpan.

                </p>

                <div class="manual-summary-grid">

                    <div class="manual-summary-item">

                        <span>PARAMETER</span>

                        <strong id="summary-parameter">—</strong>

                    </div>

                    <div class="manual-summary-item">

                        <span>HASIL PENGUKURAN</span>

                        <strong id="summary-result">—</strong>

                    </div>

                    <div class="manual-summary-item">

                        <span>METODE PENGUKURAN</span>

                        <strong id="summary-method">—</strong>

                    </div>

                    <div class="manual-summary-item">

                        <span>WAKTU PENGUKURAN</span>

                        <strong id="summary-time">—</strong>

                    </div>

                    <div class="manual-summary-item">

                        <span>SUMBER DATA</span>

                        <strong>MANUAL (Preview)</strong>

                    </div>

                    <div class="manual-summary-item">

                        <span>STATUS KUALITAS</span>

                        <strong>Menunggu validasi backend</strong>

                    </div>

                    <div class="manual-summary-item manual-wide">

                        <span>ALASAN INPUT MANUAL</span>

                        <strong id="summary-reason">—</strong>

                    </div>

                </div>

            </section>

        @endif

        {{-- =====================================
             TOMBOL AKSI
             ===================================== --}}

        <div class="manual-actions">

            <a href="{{ route('kader.assistance.show') }}"
               class="kader-btn kader-btn-light"
               id="manual-cancel">

                Batal

            </a>

            @if($isLocal)

                <button
                    type="button"
                    class="kader-btn manual-preview-btn"
                    id="manual-preview-button">

                    Periksa Input

                </button>

            @endif

            <button
                type="button"
                class="kader-btn kader-btn-primary"
                disabled>

                Simpan Hasil Manual

            </button>

        </div>

        <p class="manual-action-note">

            Penyimpanan hasil manual belum terintegrasi.
            Pemeriksaan format input tidak menggantikan
            validasi pengukuran oleh backend.

        </p>

    </div>

    {{-- LOGO POJOK KIRI BAWAH --}}

    <div class="kader-bottom-section manual-bottom-section">

        <img
            src="{{ asset('images/kader/logo-sehati.png') }}"
            alt="Logo SEHATI"
            class="kader-footer-logo">

    </div>

    <div class="kader-footer-text">

        SEHATI • Prototype layanan kesehatan desa
        (simulasi)

    </div>

</div>

{{-- =========================================
     JAVASCRIPT
     ========================================= --}}

@if($isLocal)

<script>

(() => {

    const get = id => document.getElementById(id);

    const parameter = get('manual-parameter');
    const method = get('manual-method');
    const otherMethod = get('manual-other-method');
    const reason = get('manual-reason');
    const otherReason = get('manual-other-reason');

    const bloodPressure = get('manual-blood-pressure');
    const singleMeasurement = get('manual-single-measurement');

    const systolic = get('manual-systolic');
    const diastolic = get('manual-diastolic');
    const result = get('manual-result');
    const unit = get('manual-unit');

    const time = get('manual-time');
    const deviceId = get('manual-device-id');
    const notes = get('manual-notes');

    const characterCount = get('manual-character-count');

    const previewButton = get('manual-preview-button');
    const cancelButton = get('manual-cancel');

    const validationMessage = get('manual-validation-message');
    const summary = get('manual-summary');

    /*
     * Konfigurasi tampilan parameter.
     *
     * Bukan batas klinis atau aturan EWS.
     */

    const configurations = {

        blood_pressure: {

            label: 'Tekanan Darah',

            unit: 'mmHg',

            methods: [
                ['manual_bp', 'Tensimeter manual'],
                ['digital_bp', 'Tensimeter digital terpisah']
            ]

        },

        spo2: {

            label: 'Saturasi Oksigen (SpO₂)',

            unit: '%',

            placeholder: 'Contoh: 98',

            methods: [
                ['oximeter', 'Pulse oximeter terpisah']
            ]

        },

        pulse: {

            label: 'Denyut Nadi',

            unit: 'bpm',

            placeholder: 'Contoh: 88',

            methods: [
                ['manual_pulse', 'Pengukuran nadi manual'],
                ['oximeter', 'Pulse oximeter terpisah']
            ]

        },

        temperature: {

            label: 'Suhu Tubuh',

            unit: '°C',

            placeholder: 'Contoh: 36.5',

            methods: [
                ['digital_thermometer', 'Termometer digital'],
                ['infrared_thermometer', 'Termometer inframerah terpisah']
            ]

        },

        weight: {

            label: 'Berat Badan',

            unit: 'kg',

            placeholder: 'Contoh: 60',

            methods: [
                ['manual_scale', 'Timbangan manual'],
                ['digital_scale', 'Timbangan digital terpisah']
            ]

        },

        height: {

            label: 'Tinggi Badan',

            unit: 'cm',

            placeholder: 'Contoh: 165',

            methods: [
                ['height_measure', 'Alat ukur tinggi badan'],
                ['infantometer', 'Alat ukur panjang badan']
            ]

        }

    };

    let isDirty = false;

    /*
     * Menghapus ringkasan lama jika
     * formulir mengalami perubahan.
     */

    function invalidatePreview() {

        summary.hidden = true;

        validationMessage.hidden = true;

    }

    /*
     * Mengganti pilihan alat sesuai parameter.
     */

    function updateMethods(configuration) {

        method.replaceChildren();

        method.add(
            new Option('Pilih alat pemeriksaan', '')
        );

        if (configuration) {

            configuration.methods.forEach(item => {

                method.add(
                    new Option(item[1], item[0])
                );

            });

            method.add(
                new Option(
                    'Alat pemeriksaan lainnya',
                    'other'
                )
            );

        }

        otherMethod.value = '';

        otherMethod.hidden = true;

        otherMethod.disabled = true;

    }

    /*
     * Menyesuaikan kolom hasil dan satuan.
     */

    function updateParameter() {

        const configuration =
            configurations[parameter.value];

        const isBloodPressure =
            parameter.value === 'blood_pressure';

        bloodPressure.hidden = !isBloodPressure;

        singleMeasurement.hidden =
            isBloodPressure || !configuration;

        systolic.disabled = !isBloodPressure;

        diastolic.disabled = !isBloodPressure;

        result.disabled =
            isBloodPressure || !configuration;

        /*
         * Hapus input lama agar nilai dari parameter
         * sebelumnya tidak ikut digunakan.
         */

        systolic.value = '';

        diastolic.value = '';

        result.value = '';

        result.removeAttribute('max');

        if (configuration) {

            unit.textContent = configuration.unit;

            result.placeholder =
                configuration.placeholder ??
                'Masukkan hasil pengukuran';

            /*
             * SpO₂ tidak dapat melebihi 100%.
             * Ini validasi struktur, bukan penilaian EWS.
             */

            if (parameter.value === 'spo2') {

                result.max = '100';

            }

        }

        updateMethods(configuration);

        invalidatePreview();

    }

    /*
     * Menampilkan kolom metode lainnya.
     */

    method.addEventListener('change', () => {

        const showOther =
            method.value === 'other';

        otherMethod.hidden = !showOther;

        otherMethod.disabled = !showOther;

        if (!showOther) {

            otherMethod.value = '';

        }

    });

    /*
     * Menampilkan kolom alasan lainnya.
     */

    reason.addEventListener('change', () => {

        const showOther =
            reason.value === 'other';

        otherReason.hidden = !showOther;

        otherReason.disabled = !showOther;

        if (!showOther) {

            otherReason.value = '';

        }

    });

    /*
     * Mendapatkan label dari dropdown.
     */

    function selectedLabel(element) {

        return element.options[
            element.selectedIndex
        ]?.textContent.trim() ?? '';

    }

    /*
     * Menampilkan feedback validasi.
     */

    function showMessage(message, valid = false) {

        validationMessage.textContent = message;

        validationMessage.hidden = false;

        validationMessage.classList.toggle(
            'is-valid',
            valid
        );

    }

    function showError(message, field) {

        summary.hidden = true;

        showMessage(message);

        field?.focus();

    }

    /*
     * Memastikan nilai numerik tersedia
     * dan sesuai format input.
     */

    function validNumber(field) {

        return field.value.trim() !== '' &&
               Number.isFinite(field.valueAsNumber) &&
               field.validity.valid;

    }

    /*
     * Validasi awal input.
     *
     * Tidak menyatakan hasil normal atau abnormal.
     * Tidak menyimpan hasil dan tidak menentukan EWS.
     */

    function validateInput() {

        const configuration =
            configurations[parameter.value];

        if (!configuration) {

            showError(
                'Silakan pilih parameter pemeriksaan.',
                parameter
            );

            return null;

        }

        let measurementResult = '';

        if (parameter.value === 'blood_pressure') {

            if (!validNumber(systolic)) {

                showError(
                    'Masukkan nilai sistolik berupa angka bulat positif.',
                    systolic
                );

                return null;

            }

            if (!validNumber(diastolic)) {

                showError(
                    'Masukkan nilai diastolik berupa angka bulat positif.',
                    diastolic
                );

                return null;

            }

            measurementResult =
                `${systolic.value}/${diastolic.value} mmHg`;

        } else {

            if (!validNumber(result)) {

                showError(
                    parameter.value === 'spo2'
                        ? 'Masukkan nilai SpO₂ antara 0 dan 100%.'
                        : 'Masukkan hasil pengukuran dalam format angka yang sesuai.',
                    result
                );

                return null;

            }

            measurementResult =
                `${result.value} ${configuration.unit}`;

        }

        if (!method.value) {

            showError(
                'Silakan pilih metode atau alat pemeriksaan.',
                method
            );

            return null;

        }

        if (
            method.value === 'other' &&
            !otherMethod.value.trim()
        ) {

            showError(
                'Tuliskan nama alat pemeriksaan.',
                otherMethod
            );

            return null;

        }

        /*
         * Waktu input menggunakan WIB.
         */

        if (!time.value || !time.validity.valid) {

            showError(
                'Masukkan waktu pengukuran yang valid.',
                time
            );

            return null;

        }

        const measuredAt =
            new Date(`${time.value}:00+07:00`);

        if (
            Number.isNaN(measuredAt.getTime()) ||
            measuredAt.getTime() > Date.now()
        ) {

            showError(
                'Waktu pengukuran tidak boleh berada di masa depan.',
                time
            );

            return null;

        }

        if (!reason.value) {

            showError(
                'Silakan pilih alasan input manual.',
                reason
            );

            return null;

        }

        if (
            reason.value === 'other' &&
            !otherReason.value.trim()
        ) {

            showError(
                'Tuliskan alasan input manual.',
                otherReason
            );

            return null;

        }

        /*
         * Data hanya digunakan untuk membuat
         * ringkasan pada halaman saat ini.
         */

        return {

            parameter: configuration.label,

            result: measurementResult,

            method: method.value === 'other'
                ? otherMethod.value.trim()
                : selectedLabel(method),

            time: new Intl.DateTimeFormat('id-ID', {

                timeZone: 'Asia/Jakarta',

                dateStyle: 'medium',

                timeStyle: 'short'

            }).format(measuredAt) + ' WIB',

            reason: reason.value === 'other'
                ? otherReason.value.trim()
                : selectedLabel(reason)

        };

    }

    /*
     * Menampilkan ringkasan data.
     */

    previewButton.addEventListener('click', () => {

        const data = validateInput();

        if (!data) {

            return;

        }

        get('summary-parameter').textContent =
            data.parameter;

        get('summary-result').textContent =
            data.result;

        get('summary-method').textContent =
            data.method;

        get('summary-time').textContent =
            data.time;

        get('summary-reason').textContent =
            data.reason;

        summary.hidden = false;

        showMessage(
            'Format input telah diperiksa. ' +
            'Data belum tersimpan dan belum divalidasi ' +
            'secara klinis oleh backend.',
            true
        );

        summary.scrollIntoView({

            behavior: 'smooth',

            block: 'nearest'

        });

    });

    /*
     * Mencatat perubahan formulir.
     */

    [
        parameter,
        systolic,
        diastolic,
        result,
        method,
        otherMethod,
        time,
        deviceId,
        reason,
        otherReason,
        notes

    ].forEach(field => {

        field.addEventListener('input', () => {

            isDirty = true;

            invalidatePreview();

        });

        field.addEventListener('change', () => {

            isDirty = true;

            invalidatePreview();

        });

    });

    parameter.addEventListener(
        'change',
        updateParameter
    );

    /*
     * Penghitung karakter catatan.
     */

    notes.addEventListener('input', () => {

        characterCount.textContent =
            notes.value.length;

    });

    /*
     * Konfirmasi ketika pengguna
     * membatalkan input manual.
     */

    cancelButton.addEventListener('click', event => {

        if (!isDirty) {

            return;

        }

        const confirmed = window.confirm(

            'Data pengukuran belum disimpan. ' +
            'Apakah Anda yakin ingin membatalkan?'

        );

        if (!confirmed) {

            event.preventDefault();

        }

    });

    /*
     * Inisialisasi formulir.
     */

    updateParameter();

    characterCount.textContent =
        notes.value.length;

})();

</script>

@endif

@endsection
