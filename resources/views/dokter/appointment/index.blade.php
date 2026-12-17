
{{-- REQ-D08: Jadwal Telemedicine --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.appointment-styles')

@php
    $today = now('Asia/Jakarta')->toDateString();

@endphp

<div class="doctor-dashboard doctor-review doctor-appointment"
     id="appointment-page" data-availability="doctor">

    @include('dokter.partials.navbar')

    <div class="review-content">

        {{-- HEADER HALAMAN --}}
        <header class="review-page-header">

            <div class="review-breadcrumb">
                PORTAL DOKTER / JADWAL KONSULTASI
            </div>

            <h1>Jadwal Telemedicine</h1>

            <p>
                Lihat jadwal ketersediaan dan reservasi konsultasi Anda.
            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}
        <div class="review-integration-note" data-availability-status role="status">Memuat jadwal…</div>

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
                Pilih tanggal untuk melihat jadwal konsultasi.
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
                           data-availability-date>

                </div>

                <div class="appointment-capacity">

                    <span>SLOT JADWAL DOKTER</span>

                    <strong id="available-count">— / 6</strong>

                    <small>Status jadwal dokter</small>

                </div>

            </div>

            {{-- DAFTAR SLOT --}}
            <div class="appointment-slot-list" data-availability-slots></div>
            <p class="appointment-description">Pengaturan jadwal belum tersedia.</p>
        </section>

        <section class="review-card">
            <div class="appointment-section-header">
                <h2>Daftar Reservasi Konsultasi</h2>
                <span class="appointment-date-badge" id="reservation-date"></span>
            </div>
            <div class="appointment-reservation-list" data-availability-appointments></div>
        </section>
    </div>
</div>
@endsection
