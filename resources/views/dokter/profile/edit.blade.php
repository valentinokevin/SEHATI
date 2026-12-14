
{{-- REQ-D13: Edit Profil Dokter --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.profile-styles')

@php
    $isLocal = app()->environment('local');

    $doctor = auth()->user();

    $identity = [
        [
            'label' => 'NAMA LENGKAP',
            'value' => $doctor?->name ?? 'Belum tersedia',
        ],
        [
            'label' => 'EMAIL AKUN',
            'value' => $doctor?->email ?? 'Belum tersedia',
        ],
        [
            'label' => 'NOMOR SIP',
            'value' => 'Belum tersedia',
        ],
        [
            'label' => 'SPESIALISASI',
            'value' => 'Belum tersedia',
        ],
        [
            'label' => 'FASILITAS KESEHATAN',
            'value' => 'Belum tersedia',
        ],
        [
            'label' => 'ROLE PENGGUNA',
            'value' => 'Dokter',
        ],
    ];
@endphp

<div class="doctor-dashboard doctor-review doctor-profile"
     id="doctor-profile-page">

    @include('dokter.partials.navbar')

    <div class="review-content">

        {{-- HEADER HALAMAN --}}
        <header class="review-page-header">

            <div class="review-breadcrumb">
                PORTAL DOKTER / INFORMASI AKUN
            </div>

            <h1>Edit Profil Dokter</h1>

            <p>
                Kelola informasi akun, kontak, dan profil
                dokter mitra SEHATI.
            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}
        <div class="review-integration-note" role="status">
            Informasi nama dan email berasal dari akun yang
            sedang login. Data profesi dan penyimpanan
            perubahan profil belum terintegrasi dengan backend.
        </div>

        {{-- IDENTITAS DOKTER --}}
        <section class="review-card">

            <div class="profile-identity-header">

                <div class="profile-avatar">

                    <svg width="48"
                         height="48"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <circle cx="12" cy="7" r="4"/>

                        <path d="M4 22v-3a8 8 0 0 1 16 0v3"/>

                    </svg>

                </div>

                <div class="profile-identity-text">

                    <h2>
                        {{ $doctor?->name ?? 'Dokter Mitra' }}
                    </h2>

                    <p>
                        {{ $doctor?->email ?? 'Email belum tersedia' }}
                    </p>

                    <span class="profile-role">
                        Dokter Mitra SEHATI
                    </span>

                </div>

            </div>

            <div class="profile-divider"></div>

            <h2>Identitas &amp; Informasi Profesi</h2>

            <div class="profile-information-grid">

                @foreach($identity as $item)

                    <div class="review-info-box profile-info-box">

                        <div class="profile-info-label">

                            <span>{{ $item['label'] }}</span>

                            <svg width="15"
                                 height="15"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <rect x="4"
                                      y="10"
                                      width="16"
                                      height="12"
                                      rx="2"/>

                                <path d="M8 10V6a4 4 0 0 1 8 0v4"/>

                            </svg>

                        </div>

                        <strong>
                            {{ $item['value'] }}
                        </strong>

                    </div>

                @endforeach

            </div>

            <div class="profile-verification-note">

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
                    Identitas resmi, email akun, nomor SIP,
                    spesialisasi, dan fasilitas kesehatan
                    tidak dapat diubah melalui formulir ini.
                    Perubahan informasi profesi memerlukan
                    verifikasi sesuai ketentuan sistem.
                </p>

            </div>

        </section>

        {{-- FORMULIR KONTAK --}}
        <section class="review-card">

            <h2>Informasi Kontak</h2>

            <p class="profile-description">
                Perbarui informasi kontak yang relevan
                untuk kebutuhan koordinasi pelayanan.
            </p>

            <fieldset class="profile-fieldset"
                      @disabled(!$isLocal)>

                <legend class="visually-hidden">
                    Formulir informasi kontak dokter
                </legend>

                <div class="profile-form-grid">

                    {{-- Nomor Telepon --}}
                    <div class="review-form-group">

                        <label for="doctor-phone">
                            NOMOR TELEPON
                        </label>

                        <input
                            type="tel"
                            id="doctor-phone"
                            class="form-control profile-input"
                            placeholder="Masukkan nomor kontak"
                            maxlength="20"
                            autocomplete="off">

                    </div>

                    {{-- Informasi tambahan --}}
                    <div class="review-form-group profile-wide">

                        <label for="doctor-additional-info">
                            INFORMASI TAMBAHAN
                        </label>

                        <textarea
                            id="doctor-additional-info"
                            class="form-control profile-input"
                            rows="4"
                            maxlength="500"
                            placeholder="Masukkan informasi tambahan yang relevan..."></textarea>

                    </div>

                </div>

            </fieldset>

            <p class="profile-form-note">
                Gunakan data sintetis untuk demonstrasi.
                Perubahan formulir belum disimpan ke database.
            </p>

            {{-- STATUS PERUBAHAN --}}
            @if($isLocal)

                <div class="profile-draft-notice"
                     id="profile-draft-notice"
                     role="status"
                     hidden>

                    Terdapat perubahan pada formulir preview
                    yang belum disimpan.

                </div>

            @endif

        </section>

        {{-- INFORMASI JADWAL --}}
        <section class="review-card profile-schedule-card">

            <h2>Jadwal Pelayanan</h2>

            <div class="profile-schedule-grid">

                <div class="review-info-box">

                    <span>JAM TELEMEDICINE</span>

                    <strong>
                        13.00 – 16.00 WIB
                    </strong>

                </div>

                <div class="review-info-box">

                    <span>DURASI KONSULTASI</span>

                    <strong>
                        30 menit per sesi
                    </strong>

                </div>

            </div>

            <p class="profile-form-note">
                Ketersediaan konsultasi diatur berdasarkan
                tanggal dan sesi melalui halaman Jadwal
                Telemedicine.
            </p>

            <a href="{{ route('dokter.appointment.index') }}"
               class="review-btn review-btn-light">

                Kelola Jadwal Konsultasi →

            </a>

        </section>

        {{-- TOMBOL AKSI --}}
        <div class="review-actions profile-actions">

            <a href="{{ route('dokter.dashboard') }}"
               id="profile-cancel"
               class="review-btn review-btn-light">

                Batal

            </a>

            <button type="button"
                    class="review-btn review-btn-primary"
                    disabled>

                Simpan Perubahan

            </button>

        </div>

    </div>

    {{-- LOGO DAN LOGOUT --}}
    <div class="doctor-bottom-section profile-bottom-section">

        <div class="doctor-bottom-brand">

            <img
                src="{{ asset('images/dokter/logo-sehati.png') }}"
                alt="Logo SEHATI"
                class="doctor-footer-logo">

        </div>

        {{-- LOGOUT --}}
        <form method="POST"
              action="{{ route('logout') }}"
              id="doctor-logout-form">

            @csrf

            <button type="button"
                    class="profile-logout-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#doctorLogoutModal">

                <svg width="20"
                     height="20"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5"/>

                    <path d="M16 17l5-5-5-5M21 12H9"/>

                </svg>

                Keluar Akun

            </button>

        </form>

    </div>

</div>

{{-- MODAL KONFIRMASI LOGOUT --}}
<div class="modal fade doctor-profile-modal"
     id="doctorLogoutModal"
     tabindex="-1"
     aria-labelledby="doctorLogoutTitle"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-body">

                <div class="profile-modal-icon">

                    <svg width="34"
                         height="34"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5"/>

                        <path d="M16 17l5-5-5-5M21 12H9"/>

                    </svg>

                </div>

                <h2 id="doctorLogoutTitle">
                    Keluar dari Akun?
                </h2>

                <p>
                    Apakah Anda yakin ingin keluar dari
                    portal dokter SEHATI?
                    Perubahan formulir yang belum disimpan
                    akan hilang.
                </p>

                <div class="profile-modal-actions">

                    <button type="button"
                            class="profile-modal-cancel"
                            data-bs-dismiss="modal">

                        Batal

                    </button>

                    <button type="submit"
                            form="doctor-logout-form"
                            class="profile-modal-confirm">

                        Ya, Keluar

                    </button>

                </div>

            </div>

        </div>

    </div>

</div>

{{-- INTERAKSI FORMULIR PREVIEW --}}
@if($isLocal)

<script>

(() => {

    const phone =
        document.getElementById('doctor-phone');

    const additionalInfo =
        document.getElementById('doctor-additional-info');

    const draftNotice =
        document.getElementById('profile-draft-notice');

    const cancelButton =
        document.getElementById('profile-cancel');

    /*
     * Memeriksa perubahan formulir.
     */

    function hasChanges() {

        return phone.value.trim() !== '' ||
               additionalInfo.value.trim() !== '';

    }

    /*
     * Menampilkan informasi perubahan draft.
     */

    function updateDraftStatus() {

        draftNotice.hidden = !hasChanges();

    }

    phone.addEventListener(
        'input',
        updateDraftStatus
    );

    additionalInfo.addEventListener(
        'input',
        updateDraftStatus
    );

    /*
     * Konfirmasi apabila membatalkan perubahan.
     */

    cancelButton.addEventListener('click', (event) => {

        if (!hasChanges()) {

            return;

        }

        const confirmed = window.confirm(
            'Perubahan belum disimpan. ' +
            'Apakah Anda yakin ingin membatalkan perubahan?'
        );

        if (!confirmed) {

            event.preventDefault();

        }

    });

    updateDraftStatus();

})();

</script>

@endif

@endsection
