
{{-- REQ-D07: Pembuatan Resep Digital --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.prescription-styles')

<div class="doctor-dashboard doctor-review doctor-prescription">

    @include('dokter.partials.navbar')

    <div class="review-content">

        {{-- HEADER HALAMAN --}}
        <header class="review-page-header">

            <div class="review-breadcrumb">
                PORTAL DOKTER / e-PRESCRIPTION DEMO
            </div>

            <h1>Pembuatan Resep Digital</h1>

            <p>
                Dokter mitra meninjau alergi, menentukan obat
                dan mengonfirmasi penerbitan resep (simulasi).
            </p>

        </header>

        {{-- STATUS INTEGRASI --}}
        <div class="review-integration-note" role="status">
            Preview antarmuka. Data pasien dan penyimpanan
            resep belum terintegrasi dengan backend.
        </div>

        {{-- DATA PASIEN DAN PERINGATAN --}}
        <section class="review-card prescription-warning">

            <h2>Data Pasien &amp; Peringatan</h2>

            <div class="prescription-patient-grid">

                <div class="review-info-box">
                    <span>NAMA</span>
                    <strong>Belum tersedia</strong>
                </div>

                <div class="review-info-box">
                    <span>RIWAYAT</span>
                    <strong>Belum tersedia</strong>
                </div>

                <div class="review-info-box">
                    <span>KUNJUNGAN</span>
                    <strong>—</strong>
                </div>

            </div>

            <p class="prescription-allergy" role="note">
                <strong>PERINGATAN ALERGI:</strong>
                Status alergi pasien belum diketahui.
                Periksa interaksi dan kesesuaian obat
                sebelum penerbitan.
            </p>

        </section>

        {{-- FORMULIR RESEP --}}
        <section class="review-card prescription-form-card">

            <h2>Formulir Resep Dokter (Simulasi)</h2>

            <fieldset
                class="prescription-fields"
                @disabled(!app()->environment('local'))>

                <legend class="visually-hidden">
                    Formulir resep simulasi
                </legend>

                <div class="prescription-form-grid">

                    {{-- Nama Obat --}}
                    <div class="review-form-group">

                        <label for="medicine-name">
                            NAMA OBAT
                        </label>

                        <input
                            type="text"
                            id="medicine-name"
                            class="form-control prescription-input"
                            placeholder="Masukkan nama obat">

                    </div>

                    {{-- Sediaan --}}
                    <div class="review-form-group">

                        <label for="medicine-form">
                            SEDIAAN
                        </label>

                        <select
                            id="medicine-form"
                            class="form-select prescription-input">

                            <option value="">
                                Pilih sediaan
                            </option>

                            <option value="tablet">Tablet</option>
                            <option value="kapsul">Kapsul</option>
                            <option value="sirup">Sirup</option>
                            <option value="salep">Salep</option>
                            <option value="lainnya">Lainnya</option>

                        </select>

                    </div>

                    {{-- Jumlah --}}
                    <div class="review-form-group">

                        <label for="medicine-quantity">
                            JUMLAH
                        </label>

                        <input
                            type="text"
                            id="medicine-quantity"
                            class="form-control prescription-input"
                            placeholder="Masukkan jumlah dan satuan">

                    </div>

                    {{-- Aturan Pakai --}}
                    <div class="review-form-group">

                        <label for="medicine-usage">
                            ATURAN PAKAI
                        </label>

                        <input
                            type="text"
                            id="medicine-usage"
                            class="form-control prescription-input"
                            placeholder="Masukkan aturan pakai">

                    </div>

                    {{-- Durasi --}}
                    <div class="review-form-group">

                        <label for="medicine-duration">
                            DURASI
                        </label>

                        <input
                            type="text"
                            id="medicine-duration"
                            class="form-control prescription-input"
                            placeholder="Masukkan durasi">

                    </div>

                    {{-- Penulis Resep --}}
                    <div class="review-form-group">

                        <label for="prescription-author">
                            PENULIS RESEP
                        </label>

                        <input
                            type="text"
                            id="prescription-author"
                            class="form-control prescription-input"
                            value="{{ auth()->user()?->name ?? 'Belum tersedia' }}"
                            readonly>

                    </div>

                    {{-- Instruksi Tambahan --}}
                    <div class="review-form-group prescription-wide">

                        <label for="medicine-instruction">
                            INSTRUKSI TAMBAHAN
                        </label>

                        <textarea
                            id="medicine-instruction"
                            class="form-control prescription-input"
                            rows="3"
                            placeholder="Masukkan instruksi tambahan..."></textarea>

                    </div>

                </div>

            </fieldset>

            <p class="prescription-disclaimer">
                Sistem tidak menerbitkan resep resmi.
                Gunakan data sintetis untuk demonstrasi antarmuka.
            </p>

        </section>

        {{-- TOMBOL AKSI --}}
        <div class="review-actions">

            <a href="{{ route('dokter.review.edit') }}"
               class="review-btn review-btn-light">

                Kembali ke Peninjauan

            </a>

            <button
                type="button"
                class="review-btn review-btn-light"
                disabled>

                Simpan Draft Resep

            </button>

            <button
                type="button"
                class="review-btn review-btn-primary"
                disabled>

                Terbitkan Resep (Simulasi)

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
