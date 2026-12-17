
{{-- REQ-D04 & REQ-D05: Detail Triase Dokter --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')
@if(is_string(request('visit')) && \Illuminate\Support\Str::isUuid(request('visit')))
    <x-ews-result-panel :visit="request('visit')" />
@endif

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.detail-styles')

@php
    // Preview desain lokal, bukan penetapan kategori EWS.
    $preview = app()->environment('local')
        ? request()->query('preview')
        : null;

    $isPreview = in_array($preview, ['D04', 'D05'], true);
    $isRed = $preview === 'D05';
@endphp

<div class="doctor-dashboard doctor-detail">

    @include('dokter.partials.navbar')

    <div class="detail-content">

        @if(app()->environment('local'))
            <div class="detail-preview-bar">
                <span>Preview UI — belum terintegrasi</span>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('dokter.queue.show', ['preview' => 'D04']) }}"
                       class="btn btn-outline-secondary btn-sm">
                        D04 — Kuning
                    </a>

                    <a href="{{ route('dokter.queue.show', ['preview' => 'D05']) }}"
                       class="btn btn-outline-secondary btn-sm">
                        D05 — Merah
                    </a>
                </div>
            </div>
        @endif

        @if(!$isPreview)

            <section class="detail-card">
                <h1>Detail Pemeriksaan</h1>
                <p class="mb-3">
                    Data kunjungan belum terintegrasi.
                </p>

                <a href="{{ route('dokter.queue.index') }}"
                   class="btn btn-outline-secondary">
                    Kembali ke Antrean
                </a>
            </section>

        @else

            {{-- IDENTITAS PASIEN --}}
            <section class="detail-patient-card">

                <div class="detail-avatar">
                    <svg width="36" height="36"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 22v-3a8 8 0 0 1 16 0v3"/>
                    </svg>
                </div>

                <div class="detail-patient-info">

                    @if($isRed)
                        <span class="detail-tag tag-red">
                            Waktu antrean: —
                        </span>
                    @endif

                    <div class="detail-patient-name">
                        <h1>Nama Pasien</h1>
                        <span class="detail-tag">— Tahun</span>
                    </div>

                    <span class="detail-tag">
                        Status BPJS: Belum tersedia
                    </span>

                    <p class="detail-identity-line">
                        NIK: — &nbsp; · &nbsp; Lokasi Kios: —
                    </p>

                    <p class="detail-identity-line">
                        Pendamping Bilik:
                        <strong>Belum tersedia</strong>
                    </p>

                </div>

            </section>

            <div class="detail-grid">

                {{-- KOLOM KIRI --}}
                <div class="detail-column">

                    {{-- Detail Pengukuran --}}
                    <section class="detail-card">

                        <div class="detail-card-header">
                            <h2>
                                <span class="detail-title-icon"
                                      aria-hidden="true">⌁</span>
                                Detail Pengukuran
                            </h2>

                            <span class="detail-tag">
                                Diukur — menit lalu
                            </span>
                        </div>

                        <div class="detail-vital-grid">

                            <div class="detail-vital">
                                <span>Tekanan Darah</span>
                                <strong>— / —</strong>
                                <small>mmHg</small>
                            </div>

                            <div class="detail-vital">
                                <span>Saturasi (SpO2)</span>
                                <strong>— %</strong>
                                <small>Oksimeter Optik</small>
                            </div>

                            <div class="detail-vital">
                                <span>Denyut Nadi</span>
                                <strong>—</strong>
                                <small>kali / menit</small>
                            </div>

                            <div class="detail-vital">
                                <span>Suhu Tubuh</span>
                                <strong>— °C</strong>
                                <small>Inframerah Dahi</small>
                            </div>

                            <div class="detail-vital detail-vital-wide">

                                <div>
                                    <span>
                                        Antropometri & Status Gizi
                                    </span>

                                    <strong class="detail-weight">
                                        — kg
                                    </strong>

                                    <small> / — cm</small>
                                </div>

                                <div class="detail-bmi">
                                    <span>Indeks Massa Tubuh</span>
                                    <strong>—</strong>
                                </div>

                            </div>

                        </div>

                    </section>

                    {{-- Keluhan Pasien --}}
                    <section class="detail-card">

                        <div class="detail-card-header">
                            <h2>
                                @if($isRed)
                                    Keluhan Akut Terdeteksi di Kios
                                @else
                                    Keluhan yang Dilaporkan Pasien di Kios
                                @endif
                            </h2>
                        </div>

                        @if($isRed)

                            <div class="detail-info-panel">
                                <p>
                                    Data keluhan akut belum tersedia.
                                </p>
                            </div>

                            <div class="detail-tags">
                                <span class="detail-tag">
                                    Temuan EWS: —
                                </span>
                                <span class="detail-tag">
                                    Riwayat penyakit: —
                                </span>
                            </div>

                        @else

                            <div class="detail-tags">
                                <span class="detail-tag">
                                    Keluhan: —
                                </span>
                                <span class="detail-tag">
                                    Durasi: —
                                </span>
                            </div>

                            <div class="detail-info-panel">
                                <h3>Catatan Observasi Kader Bilik:</h3>
                                <p>
                                    Data observasi kader belum tersedia.
                                </p>
                            </div>

                        @endif

                    </section>

                </div>

                {{-- KOLOM KANAN --}}
                <div class="detail-column">

                    @if($isRed)

                        {{-- D05: Koordinasi Darurat --}}
                        <section class="detail-card emergency-card">

                            <div class="detail-emergency-banner">

                                <h2>
                                    KOORDINASI BANTUAN
                                    DARURAT DESA (SIMULASI)
                                </h2>

                                <p>
                                    Notifikasi bantuan darurat hanya
                                    simulasi. Kader tetap harus
                                    menjalankan SOP darurat setempat
                                    tanpa menunggu respons online.
                                </p>

                            </div>

                            <div class="detail-info-panel">

                                <div class="detail-panel-header">
                                    <h3>Interkom Darurat Kader Kios</h3>
                                    <span class="detail-tag">
                                        Belum tersedia
                                    </span>
                                </div>

                                <p>
                                    Informasi koordinasi dengan kader
                                    belum terintegrasi.
                                </p>

                                <button type="button"
                                        class="detail-action"
                                        disabled>
                                    Buka Audio Darurat Cepat ke Kader Kios
                                </button>

                            </div>

                            <div class="detail-info-panel">

                                <div class="detail-panel-header">
                                    <h3>Status Simulasi Armada</h3>
                                    <span class="detail-tag">—</span>
                                </div>

                                <strong>Armada Desa (Simulasi)</strong>

                                <p>
                                    Status dan lokasi armada belum tersedia.
                                </p>

                                <small>
                                    Kontak darurat ditentukan
                                    oleh mitra layanan.
                                </small>

                            </div>

                            <button type="button"
                                    class="detail-action"
                                    disabled>
                                Simulasi Notifikasi Rujukan IGD
                            </button>

                            <p class="detail-action-note">
                                Pengiriman Data (Simulasi)
                            </p>

                        </section>

                    @else

                        {{-- D04: Telemedisin --}}
                        <section class="detail-card telemedicine-card">

                            <div class="detail-panel-header">

                                <span class="detail-triage-label">
                                    <i></i>
                                    TINDAK LANJUT TRIASE KUNING
                                </span>

                                <span class="detail-tag">
                                    Status Kios: —
                                </span>

                            </div>

                            <h2 class="detail-tele-title">
                                Hubungkan Telemedisin Langsung
                            </h2>

                            <p class="detail-description">
                                Konsultasi video merupakan simulasi
                                untuk konfirmasi keluhan pasien.
                                Informasi kesiapan kios belum tersedia.
                            </p>

                            <div class="detail-video-status">

                                <span class="detail-title-icon"
                                      aria-hidden="true">▣</span>

                                <div>
                                    <strong>
                                        Kamera (Simulasi)
                                    </strong>

                                    <small>
                                        Status belum tersedia
                                    </small>
                                </div>

                            </div>

                            <button type="button"
                                    class="detail-action"
                                    disabled>
                                Mulai Konsultasi (Simulasi) →
                            </button>

                        </section>

                        {{-- D04: Riwayat Medis --}}
                        <section class="detail-card">

                            <div class="detail-card-header">
                                <h2>Analisis Klinis & Riwayat Medis</h2>
                            </div>

                            <div class="detail-history-grid">

                                <div class="detail-info-panel">
                                    <small>Riwayat Diagnosis</small>
                                    <h3>Belum tersedia</h3>
                                    <p>Data riwayat pasien —</p>
                                </div>

                                <div class="detail-info-panel">
                                    <small>Informasi Alergi</small>
                                    <h3>Belum tersedia</h3>
                                    <p>Status alergi belum diketahui.</p>
                                </div>

                            </div>

                            <div class="detail-info-panel">

                                <small>Obat Rutin Sebelumnya</small>

                                <h3>Belum tersedia</h3>

                                <p>
                                    Data obat dan aturan penggunaan
                                    belum terintegrasi.
                                </p>

                            </div>

                        </section>

                    @endif

                </div>

            </div>

        @endif

    </div>

    {{-- LOGO BAWAH: sama seperti D02 dan D03 --}}
    <div class="doctor-bottom-section detail-bottom-section">
        <div class="doctor-bottom-brand">
            <img src="{{ asset('images/dokter/logo-sehati.png') }}"
                 alt="Logo SEHATI"
                 class="doctor-footer-logo">
        </div>

    @if($isPreview)
        <div class="detail-action-group">
            <a href="{{ route('dokter.review.edit', [
                'from' => $isRed ? 'D05' : 'D04'
            ]) }}"
            class="detail-review-btn">
                {{ $isRed
                    ? 'Catat Peninjauan'
                    : 'Tinjau & Beri Arahan' }}
            </a>

            @if($isRed)
                <a href="{{ route('dokter.referral.edit') }}"
                class="detail-review-btn detail-referral-btn">
                    Koordinasi Rujukan
                </a>
            @endif
        </div>

    @endif

    </div>
</div>

@endsection
