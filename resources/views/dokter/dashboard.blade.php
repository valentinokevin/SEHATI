
{{-- REQ-D02: Dashboard Dokter --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')

<div class="doctor-dashboard">

    @include('dokter.partials.navbar')

    <div class="doctor-dashboard-content">

        <h1 class="visually-hidden">Dashboard Dokter</h1>

        {{-- Statistik Dashboard --}}
        <section class="doctor-stat-grid"
                 aria-label="Ringkasan statistik">

            {{-- Kios Aktif --}}
            <article class="doctor-stat-card">

                <div class="doctor-stat-heading">
                    <span class="doctor-stat-icon"
                          aria-hidden="true">⌂</span>

                    <span class="doctor-stat-value">— Kios</span>
                </div>

                <h2>Posyandu Aktif</h2>
                <p>Kesiapan IoT (Simulasi)</p>

            </article>

            {{-- Warga Diskrining --}}
            <article class="doctor-stat-card">

                <div class="doctor-stat-heading">
                    <span class="doctor-stat-icon"
                          aria-hidden="true">◎</span>

                    <span class="doctor-stat-value">—</span>
                </div>

                <h2>Warga Diskrining</h2>
                <p>Ringkasan skrining hari ini</p>

            </article>

            {{-- EWS Hijau --}}
            <article class="doctor-stat-card stat-green">

                <div class="doctor-stat-heading">
                    <span class="doctor-stat-icon"
                          aria-hidden="true">✓</span>

                    <span class="doctor-stat-value">—</span>
                </div>

                <h2>Kategori Hijau</h2>
                <p>Skrining Rutin / Edukasi</p>

                <div class="doctor-progress-empty"
                     aria-hidden="true"></div>

            </article>

            {{-- EWS Kuning --}}
            <article class="doctor-stat-card stat-yellow">

                <div class="doctor-stat-heading">
                    <span class="doctor-stat-icon"
                          aria-hidden="true">!</span>

                    <span class="doctor-stat-value">—</span>
                </div>

                <h2>Kategori Kuning</h2>
                <p>Memerlukan telaah dokter</p>

                <small>Waktu respons belum tersedia</small>

            </article>

            {{-- EWS Merah --}}
            <article class="doctor-stat-card stat-red">

                <div class="doctor-stat-heading">
                    <span class="doctor-stat-icon"
                          aria-hidden="true">!</span>

                    <span class="doctor-stat-value">—</span>
                </div>

                <h2>Kategori Merah</h2>
                <p>Prioritas penanganan</p>

                <small class="doctor-emergency-text">
                    Prioritas Bantuan Darurat
                </small>

            </article>

        </section>

        {{-- Distribusi Kasus --}}
        <section class="doctor-chart-card"
                 aria-labelledby="distribution-title">

            <div class="doctor-chart-header">

                <h2 id="distribution-title">
                    Distribusi Kasus Harian
                </h2>

                <span class="doctor-case-badge">
                    — Kasus
                </span>

            </div>

            <div class="doctor-chart-area">

                <div class="doctor-donut"
                     aria-label="Data distribusi belum tersedia">

                    <div class="doctor-donut-center">
                        <strong>—</strong>
                        <span>SKRINING</span>
                    </div>

                </div>

                <p class="doctor-empty-text" role="status">
                    Data statistik belum terintegrasi.
                </p>

            </div>

            <div class="doctor-chart-legend">

                <div class="doctor-legend-row">
                    <span>
                        <i class="legend-dot legend-green"></i>
                        Kategori Hijau (Rutin)
                    </span>
                    <strong>—</strong>
                </div>

                <div class="doctor-legend-row">
                    <span>
                        <i class="legend-dot legend-yellow"></i>
                        Kategori Kuning (Telaah)
                    </span>
                    <strong>—</strong>
                </div>

                <div class="doctor-legend-row">
                    <span>
                        <i class="legend-dot legend-red"></i>
                        Kategori Merah (Kritis)
                    </span>
                    <strong>—</strong>
                </div>

            </div>

        </section>

    </div>

    {{-- Bottom Section --}}
    <div class="doctor-bottom-section">

        <div class="doctor-bottom-brand">
            <img src="{{ asset('images/dokter/logo-sehati.png') }}"
                 alt="Logo SEHATI"
                class="doctor-footer-logo">
        </div>

        <a href="{{ route('dokter.appointment.index') }}"
           class="btn doctor-appointment-btn">
            Jadwal Konsultasi
        </a>

    </div>

</div>

@endsection
