
{{-- REQ-D06: Peninjauan Hasil Pemeriksaan --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')

@php
    // Konteks navigasi preview, bukan kategori EWS pasien.
    $isLocal = app()->environment('local');
    $fromRed = $isLocal && request()->query('from') === 'D05';
@endphp

<div class="doctor-dashboard doctor-review">

    @include('dokter.partials.navbar')

    <div class="review-content">

        {{-- HEADER --}}
        <header class="review-page-header">

            <div class="review-breadcrumb">
                PORTAL DOKTER /
                {{ $fromRed ? 'PREVIEW PENINJAUAN MERAH' : 'PENINJAUAN DOKTER' }}
            </div>

            <h1>Peninjauan Hasil Pemeriksaan</h1>

            <p>
                Tinjau data pasien dan berikan arahan klinis.
                EWS merupakan skrining awal, bukan diagnosis.
            </p>

        </header>

        <div class="review-integration-note" role="status">
            Preview antarmuka. Data pemeriksaan dan penyimpanan
            arahan belum terintegrasi dengan backend.
        </div>

        {{-- DATA PEMERIKSAAN --}}
        <section class="review-card">

            <h2>Data Pemeriksaan Pasien</h2>

            <div class="review-patient-grid">

                <div class="review-info-box">
                    <span>PASIEN</span>
                    <strong>Nama Pasien • — th</strong>
                </div>

                <div class="review-info-box">
                    <span>LOKASI</span>
                    <strong>Lokasi kios belum tersedia</strong>
                </div>

                <div class="review-info-box">
                    <span>STATUS EWS</span>
                    <strong>Belum tersedia</strong>
                </div>

            </div>

            {{-- Hasil Pengukuran --}}
            <div class="review-vitals">

                <div class="review-vital">
                    <span>TEKANAN DARAH</span>
                    <strong>— / —</strong>
                    <small>mmHg</small>
                </div>

                <div class="review-vital">
                    <span>SpO₂</span>
                    <strong>— %</strong>
                    <small>Saturasi oksigen</small>
                </div>

                <div class="review-vital">
                    <span>DENYUT NADI</span>
                    <strong>— bpm</strong>
                    <small>Hasil pengukuran</small>
                </div>

                <div class="review-vital">
                    <span>SUHU</span>
                    <strong>— °C</strong>
                    <small>Hasil simulasi</small>
                </div>

            </div>

        </section>

        {{-- KELOMPOK KELUHAN DAN CATATAN --}}
        <div class="review-main-grid">

            {{-- Keluhan dan Riwayat --}}
            <section class="review-card review-history-card">

                <h2>Keluhan &amp; Riwayat</h2>

                <p>
                    Data keluhan pasien belum tersedia.
                </p>

                <p class="review-muted">
                    Riwayat penyakit: —
                </p>

                <p class="review-muted">
                    Obat rutin: —
                </p>

                <p class="review-allergy">
                    Alergi obat: Belum diketahui
                </p>

                <p class="review-companion">
                    Pendamping: Belum tersedia
                </p>

            </section>

            {{-- Catatan dan Keputusan --}}
            <section class="review-card review-decision-card">

                <h2>Catatan &amp; Keputusan Dokter</h2>

                <div class="review-form-group">

                    <label for="doctor-assessment">
                        PENILAIAN DOKTER
                    </label>

                    <textarea
                        id="doctor-assessment"
                        class="form-control review-input"
                        rows="3"
                        placeholder="Masukkan hasil penilaian dokter..."
                        @disabled(!$isLocal)
                    ></textarea>

                </div>

                <div class="review-form-group">

                    <label for="doctor-instruction">
                        ARAHAN / TINDAK LANJUT
                    </label>

                    <textarea
                        id="doctor-instruction"
                        class="form-control review-input"
                        rows="3"
                        placeholder="Masukkan arahan tindak lanjut..."
                        @disabled(!$isLocal)
                    ></textarea>

                </div>

                @if($fromRed)
                    <p class="review-helper review-allergy">
                        Preview peninjauan kasus merah.
                        Penanganan darurat mengikuti SOP setempat
                        tanpa menunggu respons online.
                    </p>
                @else
                    <p class="review-helper">
                        Pilihan tindak lanjut: edukasi,
                        konsultasi lanjutan, resep dokter,
                        atau pemeriksaan di faskes.
                    </p>
                @endif

                <p class="review-draft-status">
                    Status: Preview draft — belum disimpan
                </p>

            </section>

        </div>

        {{-- ACTION BUTTONS --}}
        <div class="review-actions">

            @if($isLocal)

                <a href="{{ route('dokter.queue.show', [
                    'preview' => $fromRed ? 'D05' : 'D04'
                ]) }}"
                   class="review-btn review-btn-light">

                    {{ $fromRed
                        ? 'Kembali ke Detail Merah'
                        : 'Kembali ke Detail Kuning' }}

                </a>

                @if(!$fromRed)

                    <a href="{{ route('dokter.appointment.index') }}"
                       class="review-btn review-btn-light">
                        Jadwalkan Konsultasi
                    </a>

                    <a href="{{ route('dokter.prescription.edit') }}"
                       class="review-btn review-btn-primary">
                        Buat Resep Digital
                    </a>

                @else

                    <a href="{{ route('dokter.referral.edit') }}"
                       class="review-btn review-btn-light">
                        Koordinasi Rujukan
                    </a>

                @endif

            @else

                <a href="{{ route('dokter.queue.index') }}"
                   class="review-btn review-btn-light">
                    Kembali ke Antrean
                </a>

            @endif

            <button type="button"
                    class="review-btn review-btn-primary"
                    disabled>
                Simpan Arahan &amp; Selesaikan
            </button>

        </div>

    </div>

    {{-- LOGO POJOK KIRI BAWAH --}}
    <div class="doctor-bottom-section review-bottom-section">

        <div class="doctor-bottom-brand">
            <img
                src="{{ asset('images/dokter/logo-sehati.png') }}"
                alt="Logo SEHATI"
                class="doctor-footer-logo">
        </div>

    </div>

</div>

@endsection
