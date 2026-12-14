
{{-- REQ-D12: Resume Medis Kunjungan --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.history-detail-styles')

@php
    $isLocal = app()->environment('local');

    $today = now('Asia/Jakarta');

    /*
     * Data sintetis khusus preview lokal.
     * Identitas disesuaikan dengan data contoh D11.
     */

    $records = $isLocal ? [

        'DEMO-RM-001' => [
            'id' => 'DEMO-RM-001',
            'name' => 'Pasien Demo A',
            'age' => '31 tahun',
            'gender' => 'Perempuan',
            'kiosk' => 'Kios Demo 01',
            'date' => $today->copy()->subDay()->toDateString(),
            'time' => '14:20',
            'ews' => 'Kuning',
            'status' => 'Selesai',
            'service' => 'Telemedicine',
            'condition' => 'Belum tersedia',
            'doctor' => 'Belum terverifikasi',
            'blood_pressure' => '— / —',
            'pulse' => '—',
            'spo2' => '—',
            'temperature' => '—',
            'bmi' => '—',
            'complaint' => 'Data keluhan belum tersedia.',
            'allergy' => 'Belum diketahui',
            'note' => 'Contoh dokumentasi peninjauan dokter.',
            'action' => 'Simulasi konsultasi dan pencatatan arahan dokter.',
            'follow_up' => 'Rencana tindak lanjut belum tersedia.',
        ],

        'DEMO-RM-002' => [
            'id' => 'DEMO-RM-002',
            'name' => 'Pasien Demo B',
            'age' => '64 tahun',
            'gender' => 'Laki-laki',
            'kiosk' => 'Kios Demo 02',
            'date' => $today->toDateString(),
            'time' => '09:15',
            'ews' => 'Merah',
            'status' => 'Dalam Rujukan',
            'service' => 'Rujukan',
            'condition' => 'Belum tersedia',
            'doctor' => 'Belum terverifikasi',
            'blood_pressure' => '— / —',
            'pulse' => '—',
            'spo2' => '—',
            'temperature' => '—',
            'bmi' => '—',
            'complaint' => 'Data keluhan belum tersedia.',
            'allergy' => 'Belum diketahui',
            'note' => 'Contoh kasus koordinasi rujukan darurat.',
            'action' => 'Simulasi koordinasi kader dan fasilitas kesehatan. Belum ada pengiriman ambulans atau penerimaan pasien yang terverifikasi.',
            'follow_up' => 'Informasi tindak lanjut rujukan belum terverifikasi.',
        ],

        'DEMO-RM-003' => [
            'id' => 'DEMO-RM-003',
            'name' => 'Pasien Demo C',
            'age' => '71 tahun',
            'gender' => 'Perempuan',
            'kiosk' => 'Kios Demo 03',
            'date' => $today->copy()->subDays(5)->toDateString(),
            'time' => '10:30',
            'ews' => 'Kuning',
            'status' => 'Selesai',
            'service' => 'Resep Digital',
            'condition' => 'Belum tersedia',
            'doctor' => 'Belum terverifikasi',
            'blood_pressure' => '— / —',
            'pulse' => '—',
            'spo2' => '—',
            'temperature' => '—',
            'bmi' => '—',
            'complaint' => 'Data keluhan belum tersedia.',
            'allergy' => 'Belum diketahui',
            'note' => 'Contoh catatan pemeriksaan dan arahan dokter.',
            'action' => 'Dokumentasi resep digital simulasi. Tidak ada resep resmi yang diterbitkan.',
            'follow_up' => 'Rencana tindak lanjut belum tersedia.',
        ],

    ] : [];

    /*
     * Mengambil data berdasarkan ID preview dari D11.
     * Tidak digunakan untuk mengakses rekam medis aktual.
     */

    $previewId = $isLocal
        ? request()->query('preview')
        : null;

    $record = is_string($previewId)
        ? ($records[$previewId] ?? null)
        : null;

    $isRed = $record && $record['ews'] === 'Merah';

    $visitDate = $record
        ? \Illuminate\Support\Carbon::parse($record['date'])
            ->locale('id')
            ->translatedFormat('d F Y')
        : null;

@endphp

<div class="doctor-dashboard doctor-review doctor-history-detail">

    @include('dokter.partials.navbar')

    <div class="review-content">

        {{-- HEADER HALAMAN --}}
        <header class="review-page-header">

            <div class="review-breadcrumb">
                PORTAL DOKTER / RIWAYAT PENANGANAN
            </div>

            <h1>Resume Medis Kunjungan</h1>

            <p>

                @if($record)

                    {{ $record['name'] }}
                    • {{ $record['age'] }}
                    • {{ $record['kiosk'] }}
                    • Data demonstrasi SEHATI.

                @else

                    Dokumentasi riwayat pemeriksaan dan
                    penanganan pasien oleh dokter.

                @endif

            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}
        <div class="review-integration-note" role="status">
            Preview resume medis. Data contoh bersifat sintetis
            dan bukan rekam medis pasien sebenarnya.
            Penyimpanan riwayat belum terintegrasi dengan backend.
        </div>

        @if($record)

            {{-- IDENTITAS DAN INFORMASI KUNJUNGAN --}}
            <section class="review-card">

                <div class="resume-section-header">

                    <h2>Identitas &amp; Informasi Kunjungan</h2>

                    <span class="resume-ews-badge
                        {{ $isRed ? 'resume-ews-red' : 'resume-ews-yellow' }}">

                        EWS {{ $record['ews'] }} (Demo)

                    </span>

                </div>

                <div class="resume-identity-grid">

                    {{-- Nama pasien --}}
                    <div class="review-info-box">

                        <span>PASIEN</span>

                        <strong>{{ $record['name'] }}</strong>

                    </div>

                    {{-- Kondisi --}}
                    <div class="review-info-box">

                        <span>KONDISI</span>

                        <strong>{{ $record['condition'] }}</strong>

                    </div>

                    {{-- ID Rekam Medis --}}
                    <div class="review-info-box">

                        <span>ID REKAM MEDIS</span>

                        <strong>{{ $record['id'] }}</strong>

                    </div>

                    {{-- Status --}}
                    <div class="review-info-box">

                        <span>STATUS PENANGANAN</span>

                        <strong class="{{ $isRed
                            ? 'resume-status-red'
                            : 'resume-status-green' }}">

                            {{ $record['status'] }}
                            ({{ $record['service'] }})

                        </strong>

                    </div>

                    {{-- Lokasi kios --}}
                    <div class="review-info-box">

                        <span>KIOS</span>

                        <strong>{{ $record['kiosk'] }}</strong>

                    </div>

                    {{-- Dokter --}}
                    <div class="review-info-box">

                        <span>DOKTER PENANGANAN</span>

                        <strong>{{ $record['doctor'] }}</strong>

                    </div>

                    {{-- Usia --}}
                    <div class="review-info-box">

                        <span>USIA</span>

                        <strong>{{ $record['age'] }}</strong>

                    </div>

                    {{-- Jenis kelamin --}}
                    <div class="review-info-box">

                        <span>JENIS KELAMIN</span>

                        <strong>{{ $record['gender'] }}</strong>

                    </div>

                    {{-- Tanggal kunjungan --}}
                    <div class="review-info-box">

                        <span>TANGGAL KUNJUNGAN</span>

                        <strong>

                            {{ $visitDate }}
                            • {{ $record['time'] }} WIB

                        </strong>

                    </div>

                </div>

            </section>

            {{-- PERINGATAN KHUSUS KASUS MERAH --}}
            @if($isRed)

                <section class="resume-warning">

                    <h2>
                        Informasi Koordinasi Rujukan
                    </h2>

                    <p>
                        Riwayat ini merupakan contoh dokumentasi
                        kasus EWS merah. Status dalam rujukan
                        tidak berarti pasien telah diterima oleh
                        fasilitas kesehatan.
                    </p>

                    <p>
                        Penanganan darurat tetap mengikuti
                        SOP setempat tanpa menunggu
                        konsultasi online.
                    </p>

                </section>

            @endif

            {{-- DATA PEMERIKSAAN --}}
            <section class="review-card">

                <h2>Data Pemeriksaan dan Keluhan</h2>

                <div class="review-vitals resume-vitals">

                    {{-- Tekanan darah --}}
                    <div class="review-vital">

                        <span>TEKANAN DARAH</span>

                        <strong>

                            {{ $record['blood_pressure'] }}

                        </strong>

                        <small>mmHg</small>

                    </div>

                    {{-- Denyut nadi --}}
                    <div class="review-vital">

                        <span>DENYUT NADI</span>

                        <strong>

                            {{ $record['pulse'] }} bpm

                        </strong>

                        <small>Nadi</small>

                    </div>

                    {{-- Saturasi oksigen --}}
                    <div class="review-vital">

                        <span>SpO₂</span>

                        <strong>

                            {{ $record['spo2'] }} %

                        </strong>

                        <small>Saturasi oksigen</small>

                    </div>

                    {{-- Suhu tubuh --}}
                    <div class="review-vital">

                        <span>SUHU TUBUH</span>

                        <strong>

                            {{ $record['temperature'] }} °C

                        </strong>

                        <small>Suhu tubuh</small>

                    </div>

                    {{-- Indeks massa tubuh --}}
                    <div class="review-vital">

                        <span>IMT</span>

                        <strong>

                            {{ $record['bmi'] }}

                        </strong>

                        <small>Indeks Massa Tubuh</small>

                    </div>

                </div>

                {{-- Keluhan pasien --}}
                <div class="resume-complaint">

                    <strong>Keluhan:</strong>

                    <p>{{ $record['complaint'] }}</p>

                </div>

                {{-- Alergi --}}
                <p class="resume-allergy">

                    <strong>Alergi obat:</strong>
                    {{ $record['allergy'] }}.

                </p>

                <p class="resume-disclaimer">
                    EWS merupakan skrining awal, bukan diagnosis.
                    Penilaian klinis dan tindak lanjut merupakan
                    kewenangan tenaga kesehatan.
                </p>

            </section>

            {{-- CATATAN DOKTER DAN TINDAK LANJUT --}}
            <section class="review-card">

                <h2>Catatan Dokter &amp; Tindak Lanjut</h2>

                <div class="resume-doctor-note">

                    <span>CATATAN DOKTER</span>

                    <p>{{ $record['note'] }}</p>

                </div>

                <div class="resume-doctor-note">

                    <span>TINDAKAN</span>

                    <p>{{ $record['action'] }}</p>

                </div>

                <p class="resume-note-status">

                    Status: dokumentasi simulasi.
                    Tidak berarti resep atau surat rujukan resmi
                    telah diterbitkan.

                </p>

                <div class="resume-follow-up-grid">

                    <div class="review-info-box">

                        <span>KONTROL / TINDAK LANJUT</span>

                        <strong>

                            {{ $record['follow_up'] }}

                        </strong>

                    </div>

                </div>

            </section>

            {{-- DETAIL TELEMEDICINE --}}
            @if($record['service'] === 'Telemedicine')

                <section class="review-card resume-service-card">

                    <h2>Riwayat Konsultasi Telemedicine</h2>

                    <div class="resume-identity-grid">

                        <div class="review-info-box">

                            <span>JENIS KONSULTASI</span>

                            <strong>
                                Video Call (Simulasi)
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>STATUS KONSULTASI</span>

                            <strong>
                                Selesai (Demo)
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>DURASI KONSULTASI</span>

                            <strong>
                                Belum tersedia
                            </strong>

                        </div>

                    </div>

                    <p class="resume-disclaimer">
                        Riwayat ini tidak memuat rekaman
                        audio atau video konsultasi.
                        Data durasi aktual belum terintegrasi.
                    </p>

                </section>

            @endif

            {{-- DETAIL RESEP DIGITAL --}}
            @if($record['service'] === 'Resep Digital')

                <section class="review-card resume-service-card">

                    <h2>Riwayat Resep Digital (Simulasi)</h2>

                    <div class="resume-identity-grid">

                        <div class="review-info-box">

                            <span>ID RESEP</span>

                            <strong>
                                Belum tersedia
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>DETAIL OBAT</span>

                            <strong>
                                Belum tersedia
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>STATUS RESEP</span>

                            <strong>
                                Dokumentasi simulasi
                            </strong>

                        </div>

                    </div>

                    <p class="resume-disclaimer">
                        Sistem tidak menerbitkan resep resmi.
                        Detail resep akan ditampilkan berdasarkan
                        data yang telah tersimpan pada backend.
                    </p>

                </section>

            @endif

            {{-- DETAIL RUJUKAN --}}
            @if($record['service'] === 'Rujukan')

                <section class="review-card resume-service-card">

                    <h2>Riwayat Koordinasi Rujukan</h2>

                    <div class="resume-identity-grid">

                        <div class="review-info-box">

                            <span>ID RUJUKAN</span>

                            <strong>
                                Belum tersedia
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>STATUS KOORDINASI</span>

                            <strong>
                                Belum terverifikasi
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>TUJUAN RUJUKAN</span>

                            <strong>
                                Belum tersedia
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>WAKTU KOORDINASI</span>

                            <strong>
                                Belum tersedia
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>PETUGAS KOORDINASI</span>

                            <strong>
                                Belum tersedia
                            </strong>

                        </div>

                        <div class="review-info-box">

                            <span>PENERIMAAN PASIEN</span>

                            <strong>
                                Belum terverifikasi
                            </strong>

                        </div>

                    </div>

                    <p class="resume-disclaimer">
                        Tidak ada bukti pengiriman ambulans
                        atau penerimaan pasien oleh fasilitas
                        kesehatan pada data preview ini.
                    </p>

                    @if($isLocal)

                        <div class="resume-referral-action">

                            <a href="{{ route('dokter.referral.edit') }}"
                               class="review-btn resume-referral-btn">

                                Lihat Koordinasi Rujukan (Demo)

                            </a>

                        </div>

                    @endif

                </section>

            @endif

        @else

            {{-- EMPTY STATE --}}
            <section class="review-card resume-empty">

                <svg width="52"
                     height="52"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.4"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <rect x="4" y="3"
                          width="16" height="18"
                          rx="3"/>

                    <path d="M8 8h8M8 12h8M8 16h4"/>

                </svg>

                <h2>Resume Medis Belum Tersedia</h2>

                <p>

                    @if($isLocal)

                        Pilih pasien melalui halaman Riwayat Pasien
                        untuk membuka resume medis yang sesuai.

                    @else

                        Data resume medis belum terintegrasi
                        dengan backend.

                    @endif

                </p>

            </section>

        @endif

        {{-- TOMBOL NAVIGASI --}}
        <div class="review-actions resume-actions">

            <a href="{{ route('dokter.history.index') }}"
               class="review-btn review-btn-light">

                Kembali ke Riwayat Pasien

            </a>

            <a href="{{ route('dokter.queue.index') }}"
               class="review-btn review-btn-primary">

                Kembali ke Pesan Masuk

            </a>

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
