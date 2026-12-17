
{{-- REQ-K03: Bantuan Kader Posyandu --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')
<x-ews-confirmation-panel />

@include('kader.partials.base-styles')
@include('kader.partials.assistance-styles')

@php
    $isLocal = app()->environment('local');

    $kader = auth()->user();
@endphp

<div class="kader-page kader-assistance">

    @include('kader.partials.navbar')

    <div class="kader-content assistance-content">

        {{-- HEADER HALAMAN --}}

        <header class="assistance-header">

            <div class="assistance-breadcrumb">

                SEHATI / PORTAL KADER

            </div>

            <h1>Bantuan Kader Posyandu</h1>

            <p>
                Pilih bantuan yang dibutuhkan.
                Kader mendampingi tanpa menggantikan
                keputusan dokter.
            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}

        <div class="kader-integration-note" role="status">

            Halaman pendampingan kader masih dalam tahap
            preview. Informasi permintaan bantuan dan
            sesi pemeriksaan belum terintegrasi
            dengan backend.

        </div>

        {{-- INFORMASI PENDAMPINGAN --}}

        <section class="assistance-card">

            <div class="assistance-card-heading">

                <div class="assistance-card-icon">

                    <svg width="26"
                         height="26"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <circle cx="12" cy="12" r="9"/>

                        <path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4"/>

                        <path d="M12 17h.01"/>

                    </svg>

                </div>

                <h2>Informasi / Formulir</h2>

            </div>

            {{-- IDENTITAS KADER --}}

            <div data-assistance-inbox>
                <form class="assistance-form-grid">
                    <label>Nomor kios <input class="form-control assistance-input" name="kiosk" required pattern="[1-9][0-9]{0,17}" inputmode="numeric"></label>
                    <button class="kader-btn kader-btn-primary" type="submit">Lihat permintaan</button>
                </form>
                <p role="status" aria-live="polite"></p>
                <div data-assistance-list></div>
            </div>
        </section>

        {{-- TOMBOL NAVIGASI --}}

        <div class="assistance-actions">

            {{-- KEMBALI KE PEMERIKSAAN --}}

            <button
                type="button"
                class="kader-btn kader-btn-light"
                disabled>

                Kembali ke Pemeriksaan

            </button>

            {{-- INPUT HASIL MANUAL --}}

            @if($isLocal && \Illuminate\Support\Facades\Route::has('kader.measurement.manual'))

                <a href="{{ route('kader.measurement.manual') }}"
                   class="kader-btn kader-btn-primary">

                    Input Hasil Manual

                </a>

            @else

                <button
                    type="button"
                    class="kader-btn kader-btn-primary"
                    disabled>

                    Input Hasil Manual

                </button>

            @endif

            {{-- TUTUP SESI KADER --}}

            @if($isLocal && \Illuminate\Support\Facades\Route::has('kader.kiosk.close'))

                <a href="{{ route('kader.kiosk.close') }}"
                   class="kader-btn kader-btn-light">

                    Tutup Sesi Kader

                </a>

            @else

                <button
                    type="button"
                    class="kader-btn kader-btn-light"
                    disabled>

                    Tutup Sesi Kader

                </button>

            @endif

        </div>

        <p class="assistance-action-note">

            Permintaan bantuan tercatat dalam simulasi akademik.
            Input hasil manual dan penutupan sesi
            hanya membuka halaman preview terkait.

        </p>

    </div>

    {{-- LOGO POJOK KIRI BAWAH --}}

    <div class="kader-bottom-section assistance-bottom-section">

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

{{-- JAVASCRIPT INTERAKSI FORMULIR --}}

@if($isLocal)

<script>

(() => {

    const problem =
        document.getElementById('assistance-problem');

    const device =
        document.getElementById('assistance-device');

    const notes =
        document.getElementById('assistance-notes');

    const characterCount =
        document.getElementById(
            'assistance-character-count'
        );

    const contextNote =
        document.getElementById(
            'assistance-context-note'
        );

    const contextText =
        document.getElementById(
            'assistance-context-text'
        );

    /*
     * Petunjuk pendampingan berdasarkan
     * kendala yang dipilih.
     *
     * Bukan keputusan medis atau penilaian EWS.
     */

    const problemInstructions = {

        data:
            'Dampingi warga memahami dan mengisi ' +
            'data yang diperlukan. Jangan mengubah ' +
            'identitas resmi tanpa verifikasi.',

        instruction:
            'Jelaskan kembali instruksi pada layar ' +
            'dengan bahasa yang mudah dipahami.',

        measurement:
            'Dampingi warga mengikuti petunjuk ' +
            'penggunaan alat sesuai SOP.',

        device:
            'Periksa kesiapan perangkat sesuai SOP ' +
            'sebelum melanjutkan pemeriksaan.',

        other:
            'Catat kendala yang ditemukan dan ' +
            'koordinasikan bantuan sesuai kewenangan.'

    };

    const deviceInstructions = {

        unreadable:
            'Periksa pemasangan sensor dan posisi ' +
            'pengguna sesuai petunjuk perangkat.',

        disconnected:
            'Periksa koneksi perangkat sesuai SOP. ' +
            'Jangan menganggap perangkat siap ' +
            'sebelum statusnya terverifikasi.',

        invalid:
            'Ikuti prosedur pemeriksaan kualitas ' +
            'pengukuran. Jangan mengubah hasil asli.',

        repeat:
            'Dampingi pengukuran ulang sesuai SOP ' +
            'dan petunjuk perangkat.',

        none: '',

        other:
            'Catat kendala perangkat yang ditemukan ' +
            'untuk tindak lanjut.'

    };

    /*
     * Menampilkan petunjuk sesuai
     * pilihan pada formulir.
     */

    function updateInstructions() {

        const messages = [];

        if (problemInstructions[problem.value]) {

            messages.push(
                problemInstructions[problem.value]
            );

        }

        if (deviceInstructions[device.value]) {

            messages.push(
                deviceInstructions[device.value]
            );

        }

        contextText.textContent = messages.join(' ');

        contextNote.hidden = messages.length === 0;

    }

    /*
     * Penghitung karakter catatan.
     */

    function updateCharacterCount() {

        characterCount.textContent =
            notes.value.length;

    }

    problem.addEventListener(
        'change',
        updateInstructions
    );

    device.addEventListener(
        'change',
        updateInstructions
    );

    notes.addEventListener(
        'input',
        updateCharacterCount
    );

    /*
     * Tidak ada penyimpanan ke database,
     * localStorage, atau API pada preview ini.
     */

    updateInstructions();

    updateCharacterCount();

})();

</script>

@endif

@endsection
