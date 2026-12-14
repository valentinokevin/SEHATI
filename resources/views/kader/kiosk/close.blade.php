
{{-- REQ-K04: Tutup Sesi Kader --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('kader.partials.base-styles')
@include('kader.partials.close-styles')

@php
    $kader = auth()->user();

    /*
     * Status operasional belum terintegrasi.
     * Tidak mengasumsikan bahwa data telah tersimpan
     * atau kios telah siap ditutup.
     */

    $sessionInformation = [
        [
            'label' => 'PETUGAS AKTIF',
            'value' => $kader?->name ?? 'Kader SEHATI',
        ],
        [
            'label' => 'STATUS KIOS',
            'value' => 'Belum terverifikasi',
        ],
        [
            'label' => 'DATA LOKAL',
            'value' => 'Status penyimpanan belum tersedia',
        ],
        [
            'label' => 'ANTREAN PENGIRIMAN',
            'value' => 'Belum diketahui',
        ],
    ];
@endphp

<div class="kader-page kader-close">

    @include('kader.partials.navbar')

    <div class="kader-content close-content">

        {{-- =====================================
             HEADER HALAMAN
             ===================================== --}}

        <header class="close-header">

            <div class="close-breadcrumb">

                SEHATI / PORTAL KADER

            </div>

            <h1>Tutup Sesi Kader</h1>

            <p>

                Konfirmasikan penutupan sesi dan
                pastikan informasi warga sebelumnya
                tidak ditampilkan.

            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}

        <div class="kader-integration-note" role="status">

            Halaman penutupan sesi masih dalam tahap
            preview. Status operasional kios,
            penyimpanan data, dan antrean pengiriman
            belum terintegrasi dengan backend.

        </div>

        {{-- =====================================
             INFORMASI SESI KADER
             ===================================== --}}

        <section class="close-information-card">

            <div class="close-card-heading">

                <div class="close-card-icon">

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
                              y="10"
                              width="16"
                              height="12"
                              rx="3"/>

                        <path d="M8 10V6a4 4 0 0 1 8 0v4"/>

                        <circle cx="12"
                                cy="16"
                                r="1"/>

                    </svg>

                </div>

                <h2>Informasi / Formulir</h2>

            </div>

            {{-- INFORMASI OPERASIONAL --}}

            <div class="close-information-grid">

                @foreach($sessionInformation as $item)

                    <div class="close-info-box">

                        <span>

                            {{ $item['label'] }}

                        </span>

                        <strong>

                            {{ $item['value'] }}

                        </strong>

                    </div>

                @endforeach

            </div>

            {{-- PETUNJUK PENUTUPAN SESI --}}

            <p class="close-description">

                Menutup sesi akan mengembalikan kios
                ke layar aktivasi petugas.
                Pastikan layanan warga telah
                diserahterimakan atau selesai.

            </p>

            {{-- PERINGATAN PENUTUPAN SESI --}}

            <div class="close-warning">

                <svg width="22"
                     height="22"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <path d="M10.3 3.9 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>

                    <path d="M12 9v4M12 17h.01"/>

                </svg>

                <p>

                    Jangan menutup sesi apabila
                    masih terdapat pemeriksaan warga
                    yang berlangsung atau data
                    pemeriksaan yang belum tersimpan.

                </p>

            </div>

        </section>

        {{-- =====================================
             PERSIAPAN PENUTUPAN SESI
             ===================================== --}}

        <section class="close-checklist-card">

            <h2>Persiapan Penutupan Sesi</h2>

            <p class="close-checklist-description">

                Pastikan seluruh persyaratan berikut
                terpenuhi sebelum mengakhiri
                operasional kios.

            </p>

            <div class="close-checklist">

                {{-- PEMERIKSAAN WARGA --}}

                <div class="close-checklist-item">

                    <div class="close-checklist-icon">

                        <svg width="21"
                             height="21"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <circle cx="12" cy="12" r="9"/>

                            <path d="M12 7v5l3 2"/>

                        </svg>

                    </div>

                    <div class="close-checklist-info">

                        <strong>

                            Layanan warga telah selesai

                        </strong>

                        <small>

                            Tidak ada pemeriksaan atau
                            konsultasi aktif yang
                            ditinggalkan.

                        </small>

                    </div>

                    <span class="close-checklist-status">

                        Belum diverifikasi

                    </span>

                </div>

                {{-- PENYIMPANAN DATA --}}

                <div class="close-checklist-item">

                    <div class="close-checklist-icon">

                        <svg width="21"
                             height="21"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <ellipse cx="12"
                                     cy="5"
                                     rx="8"
                                     ry="3"/>

                            <path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/>

                            <path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>

                        </svg>

                    </div>

                    <div class="close-checklist-info">

                        <strong>

                            Data pemeriksaan tersimpan

                        </strong>

                        <small>

                            Data warga tidak hilang
                            ketika sesi ditutup.

                        </small>

                    </div>

                    <span class="close-checklist-status">

                        Belum diverifikasi

                    </span>

                </div>

                {{-- SINKRONISASI --}}

                <div class="close-checklist-item">

                    <div class="close-checklist-icon">

                        <svg width="21"
                             height="21"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <path d="M20 7v5h-5M4 17v-5h5"/>

                            <path d="M5 8a8 8 0 0 1 13-3l2 2M19 16a8 8 0 0 1-13 3l-2-2"/>

                        </svg>

                    </div>

                    <div class="close-checklist-info">

                        <strong>

                            Antrean pengiriman diperiksa

                        </strong>

                        <small>

                            Data yang belum terkirim
                            ditangani sesuai mekanisme
                            sinkronisasi sistem.

                        </small>

                    </div>

                    <span class="close-checklist-status">

                        Belum diverifikasi

                    </span>

                </div>

                {{-- PRIVASI WARGA --}}

                <div class="close-checklist-item">

                    <div class="close-checklist-icon">

                        <svg width="21"
                             height="21"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <path d="m12 3 8 4v5c0 5-8 9-8 9s-8-4-8-9V7Z"/>

                            <path d="m9 12 2 2 4-4"/>

                        </svg>

                    </div>

                    <div class="close-checklist-info">

                        <strong>

                            Informasi warga dilindungi

                        </strong>

                        <small>

                            Informasi sesi sebelumnya
                            tidak ditampilkan kepada
                            pengguna berikutnya.

                        </small>

                    </div>

                    <span class="close-checklist-status">

                        Belum diverifikasi

                    </span>

                </div>

            </div>

        </section>

        {{-- =====================================
             TOMBOL NAVIGASI
             ===================================== --}}

        <div class="close-actions">

            <a href="{{ route('kader.assistance.show') }}"
               class="kader-btn kader-btn-light">

                Batal

            </a>

            <button
                type="button"
                class="kader-btn close-submit-btn"
                disabled>

                Ya, Tutup Sesi

            </button>

        </div>

        <p class="close-action-note">

            Penutupan sesi belum dapat dilakukan
            sebelum status operasional diverifikasi
            oleh backend.

        </p>

    </div>

    {{-- LOGO POJOK KIRI BAWAH --}}

    <div class="kader-bottom-section close-bottom-section">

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

@endsection