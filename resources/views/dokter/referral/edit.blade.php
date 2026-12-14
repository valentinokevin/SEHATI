
{{-- REQ-D10: Koordinasi Rujukan Darurat --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.referral-styles')

@php
    $isLocal = app()->environment('local');
@endphp

<div class="doctor-dashboard doctor-review doctor-referral">

    @include('dokter.partials.navbar')

    <div class="review-content">

        {{-- HEADER HALAMAN --}}
        <header class="review-page-header">

            <div class="review-breadcrumb">
                PORTAL DOKTER / KASUS MERAH (PREVIEW)
            </div>

            <h1>Koordinasi Rujukan Darurat</h1>

            <p>
                Nama Pasien • — tahun • Lokasi Kios —
                Bantuan segera harus berjalan sesuai SOP setempat.
            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}
        <div class="review-integration-note" role="status">
            Preview antarmuka rujukan darurat.
            Data pasien, hasil pemeriksaan, dan koordinasi
            rujukan belum terintegrasi dengan backend.
        </div>

        {{-- PERINGATAN DARURAT --}}
        <section class="review-card referral-warning">

            <h2>
                PERINGATAN: MEMERLUKAN BANTUAN SEGERA
            </h2>

            <p>
                Pada kasus EWS merah, respons petugas setempat
                tidak boleh bergantung pada koneksi internet
                atau konsultasi video.
            </p>

            <p>
                <strong>
                    Seluruh fungsi notifikasi dan rujukan
                    pada layar ini adalah SIMULASI.
                </strong>
            </p>

        </section>

        {{-- HASIL PENGUKURAN --}}
        <section class="review-card">

            <h2>Pengukuran Kritis</h2>

            <div class="review-vitals referral-vitals">

                {{-- Tekanan darah --}}
                <div class="review-vital">

                    <span>TEKANAN DARAH</span>

                    <strong>— / —</strong>

                    <small>mmHg</small>

                </div>

                {{-- Saturasi oksigen --}}
                <div class="review-vital">

                    <span>SpO₂</span>

                    <strong>— %</strong>

                    <small>Saturasi oksigen</small>

                </div>

                {{-- Denyut nadi --}}
                <div class="review-vital">

                    <span>DENYUT NADI</span>

                    <strong>— bpm</strong>

                    <small>Denyut nadi</small>

                </div>

                {{-- IMT --}}
                <div class="review-vital">

                    <span>IMT</span>

                    <strong>—</strong>

                    <small>— kg • — cm</small>

                </div>

            </div>

            <p class="referral-disclaimer">
                Data sensor digunakan sebagai peringatan dini.
                Diagnosis dan terapi merupakan kewenangan
                tenaga kesehatan.
            </p>

        </section>

        {{-- KOORDINASI DAN CATATAN RUJUKAN --}}
        <div class="referral-main-grid">

            {{-- KOORDINASI KADER DAN LAYANAN --}}
            <section class="review-card referral-coordination-card">

                <h2>Koordinasi Kader &amp; Layanan</h2>

                <div class="referral-info-list">

                    {{-- Pendamping --}}
                    <div class="review-info-box">

                        <span>PENDAMPING DI KIOS</span>

                        <strong>
                            Kader belum tersedia
                        </strong>

                    </div>

                    {{-- Lokasi --}}
                    <div class="review-info-box">

                        <span>LOKASI</span>

                        <strong>
                            Lokasi kios belum tersedia
                        </strong>

                    </div>

                    {{-- Kontak fasilitas kesehatan --}}
                    <div class="review-info-box">

                        <span>KONTAK FASKES</span>

                        <strong>
                            Kontak belum terverifikasi
                        </strong>

                    </div>

                    {{-- Status koordinasi --}}
                    <div class="review-info-box">

                        <span>STATUS KOORDINASI</span>

                        <strong>
                            Belum ada informasi
                        </strong>

                    </div>

                </div>

                {{-- Informasi layanan darurat --}}
                <div class="referral-safety-note">

                    <svg width="22"
                         height="22"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>

                        <path d="M12 9v4M12 17h.01"/>

                    </svg>

                    <p>
                        Tindak lanjut nyata dilaksanakan sesuai
                        SOP fasilitas kesehatan dan desa.
                        Nomor layanan darurat belum diverifikasi
                        pada prototipe.
                    </p>

                </div>

            </section>

            {{-- CATATAN RUJUKAN --}}
            <section class="review-card referral-record-card">

                <h2>Catatan Rujukan (Simulasi)</h2>

                <div class="referral-info-list">

                    {{-- ID Rujukan --}}
                    <div class="review-info-box">

                        <span>ID RUJUKAN</span>

                        <strong>
                            Belum tersedia
                        </strong>

                    </div>

                    {{-- Status Rujukan --}}
                    <div class="review-info-box">

                        <span>STATUS RUJUKAN</span>

                        <strong class="referral-pending-status">
                            Belum terverifikasi
                        </strong>

                    </div>

                </div>

                {{-- FORM CATATAN RUJUKAN --}}
                <fieldset class="referral-fieldset"
                          @disabled(!$isLocal)>

                    <legend class="visually-hidden">
                        Formulir catatan rujukan simulasi
                    </legend>

                    {{-- Tujuan Rujukan --}}
                    <div class="review-form-group">

                        <label for="referral-destination">
                            TUJUAN RUJUKAN
                        </label>

                        <input type="text"
                               id="referral-destination"
                               class="form-control referral-input"
                               placeholder="Masukkan tujuan rujukan">

                    </div>

                    {{-- Waktu Koordinasi --}}
                    <div class="review-form-group">

                        <label for="referral-coordination-time">
                            WAKTU KOORDINASI (WIB)
                        </label>

                        <input type="datetime-local"
                               id="referral-coordination-time"
                               class="form-control referral-input">

                    </div>

                    {{-- Petugas --}}
                    <div class="review-form-group">

                        <label for="referral-officer">
                            PETUGAS YANG BERKOORDINASI
                        </label>

                        <input type="text"
                               id="referral-officer"
                               class="form-control referral-input"
                               placeholder="Masukkan nama petugas">

                    </div>

                    {{-- Catatan --}}
                    <div class="review-form-group">

                        <label for="referral-notes">
                            CATATAN KOORDINASI
                        </label>

                        <textarea
                            id="referral-notes"
                            class="form-control referral-input"
                            rows="3"
                            placeholder="Masukkan catatan koordinasi dan tindak lanjut..."></textarea>

                    </div>

                </fieldset>

                <p class="referral-disclaimer">

                    Belum ada informasi terverifikasi mengenai
                    pengiriman ambulans atau penerimaan pasien
                    oleh fasilitas kesehatan.

                </p>

                <p class="referral-draft-status">
                    Status: Draft catatan — belum disimpan
                </p>

            </section>

        </div>

        {{-- TOMBOL NAVIGASI --}}
        <div class="review-actions referral-actions">

            @if($isLocal)

                {{-- Kembali ke D05 --}}
                <a href="{{ route('dokter.queue.show', [
                    'preview' => 'D05'
                ]) }}"
                   class="review-btn review-btn-light">

                    Kembali ke Detail Kasus

                </a>

                {{-- Catat Arahan melalui D06 --}}
                <a href="{{ route('dokter.review.edit', [
                    'from' => 'D05'
                ]) }}"
                   class="review-btn review-btn-light">

                    Catat Arahan Dokter

                </a>

            @endif

            {{-- Penyimpanan menunggu backend --}}
            <button type="button"
                    class="review-btn review-btn-primary"
                    disabled>

                Simpan Catatan &amp; Kembali ke Antrean

            </button>

        </div>

        {{-- Navigasi tanpa menyimpan --}}
        <div class="referral-back-link">

            <a href="{{ route('dokter.queue.index') }}">

                Kembali ke Antrean Tanpa Menyimpan

            </a>

        </div>

    </div>

    {{-- LOGO POJOK KIRI BAWAH --}}
    <div class="doctor-bottom-section review-bottom-section">

        <div class="doctor-bottom-brand">

            <img src="{{ asset('images/dokter/logo-sehati.png') }}"
                 alt="Logo SEHATI"
                 class="doctor-footer-logo">

        </div>

    </div>

</div>

@endsection
