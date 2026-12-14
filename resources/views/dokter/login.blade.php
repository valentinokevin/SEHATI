
{{-- REQ-D01: Login Dokter --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', 'Login Dokter')

@section('content')

@include('dokter.partials.login-styles')

<div class="doctor-login-page">

    {{-- NAVBAR LOGIN --}}

    <nav class="login-navbar"
         aria-label="Navigasi login dokter">

        <img
            src="{{ asset('images/dokter/logo-sehati.png') }}"
            alt="Logo SEHATI"
            class="login-navbar-logo">

    </nav>

    {{-- =====================================
         MAIN CONTENT
         ===================================== --}}

    <div class="login-content">

        <section class="login-card">

            <header class="login-header">

                <h1>Akses Portal Medis Dokter</h1>

                <p>
                    Silakan masuk menggunakan akun
                    dokter mitra SEHATI untuk mengakses
                    portal pelayanan kesehatan.
                </p>

            </header>

            <div class="login-main-grid">

                {{-- =================================
                     KOLOM KIRI: FORM LOGIN
                     ================================= --}}

                <form
                    method="POST"
                    action="{{ route('login.store') }}"
                    class="login-form"
                    id="doctor-login-form">

                    @csrf

                    <div class="login-form-card">

                        <h2>Informasi Akun</h2>

                        <p class="login-form-description">
                            Masukkan email dan password
                            akun dokter yang terdaftar.
                        </p>

                        {{-- PESAN ERROR BACKEND --}}

                        @if($errors->any())

                            <div class="login-error-message"
                                 role="alert">

                                <svg width="20"
                                     height="20"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     aria-hidden="true">

                                    <circle cx="12"
                                            cy="12"
                                            r="9"/>

                                    <path d="M12 7v6M12 17h.01"/>

                                </svg>

                                <div>

                                    @foreach($errors->all() as $error)

                                        <p>{{ $error }}</p>

                                    @endforeach

                                </div>

                            </div>

                        @endif

                        {{-- EMAIL --}}

                        <div class="login-form-group">

                            <label for="doctor-email">

                                Email Dokter

                            </label>

                            <div class="login-input-wrapper
                                @error('email') is-invalid @enderror">

                                <svg
                                    class="login-input-icon"
                                    width="21"
                                    height="21"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true">

                                    <rect x="3"
                                          y="5"
                                          width="18"
                                          height="14"
                                          rx="3"/>

                                    <path d="m3 7 9 6 9-6"/>

                                </svg>

                                <input
                                    type="email"
                                    id="doctor-email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="Masukkan email dokter"
                                    autocomplete="username"
                                    required
                                    @error('email')
                                        aria-invalid="true"
                                    @enderror>

                            </div>

                        </div>

                        {{-- PASSWORD --}}

                        <div class="login-form-group">

                            <label for="doctor-password">

                                Password

                            </label>

                            <div class="login-input-wrapper
                                @error('password') is-invalid @enderror">

                                <svg
                                    class="login-input-icon"
                                    width="21"
                                    height="21"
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

                                </svg>

                                <input
                                    type="password"
                                    id="doctor-password"
                                    name="password"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                    @error('password')
                                        aria-invalid="true"
                                    @enderror>

                                {{-- SHOW/HIDE PASSWORD --}}

                                <button
                                    type="button"
                                    class="login-password-toggle"
                                    id="doctor-password-toggle"
                                    aria-label="Tampilkan password"
                                    aria-controls="doctor-password"
                                    aria-pressed="false">

                                    {{-- EYE ICON --}}

                                    <svg
                                        id="doctor-eye-open"
                                        width="21"
                                        height="21"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true">

                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>

                                        <circle cx="12"
                                                cy="12"
                                                r="3"/>

                                    </svg>

                                    {{-- EYE OFF ICON --}}

                                    <svg
                                        id="doctor-eye-closed"
                                        width="21"
                                        height="21"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                        hidden>

                                        <path d="m3 3 18 18"/>

                                        <path d="M10.6 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3 3.8"/>

                                        <path d="M6.5 6.5C3.6 8.5 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5-1.4"/>

                                        <path d="M10 10a3 3 0 0 0 4 4"/>

                                    </svg>

                                </button>

                            </div>

                        </div>

                        {{-- TOMBOL LOGIN --}}

                        <button
                            type="submit"
                            class="login-submit-btn"
                            id="doctor-login-submit">

                            <span id="doctor-login-submit-text">

                                Masuk ke Portal Dokter

                            </span>

                            <svg width="20"
                                 height="20"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true">

                                <path d="M4 12h16m-6-6 6 6-6 6"/>

                            </svg>

                        </button>

                        <p class="login-security-note">

                            Gunakan akun yang telah
                            terdaftar pada sistem SEHATI.

                        </p>

                    </div>

                </form>

                {{-- =================================
                     KOLOM KANAN: INFORMASI PORTAL
                     ================================= --}}

                <aside class="login-portal-information">

                    <div class="login-portal-icon">

                        <svg width="46"
                             height="46"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.4"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <rect x="3"
                                  y="3"
                                  width="18"
                                  height="18"
                                  rx="4"/>

                            <path d="M12 7v10M7 12h10"/>

                        </svg>

                    </div>

                    <h2>Portal Dokter SEHATI</h2>

                    <p>
                        Akses informasi pemeriksaan
                        dan layanan telemedicine
                        melalui satu portal.
                    </p>

                    {{-- FITUR PORTAL --}}

                    <div class="login-feature-list">

                        {{-- PENINJAUAN --}}

                        <div class="login-feature-item">

                            <div class="login-feature-icon">

                                <svg width="23"
                                     height="23"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    <rect x="4"
                                          y="3"
                                          width="16"
                                          height="18"
                                          rx="3"/>

                                    <path d="M8 8h8M8 12h8M8 16h5"/>

                                </svg>

                            </div>

                            <div>

                                <strong>
                                    Peninjauan Pemeriksaan
                                </strong>

                                <small>
                                    Tinjau hasil skrining
                                    pasien sesuai penugasan.
                                </small>

                            </div>

                        </div>

                        {{-- TELEMEDICINE --}}

                        <div class="login-feature-item">

                            <div class="login-feature-icon">

                                <svg width="23"
                                     height="23"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    <rect x="2"
                                          y="5"
                                          width="14"
                                          height="14"
                                          rx="3"/>

                                    <path d="m16 10 6-4v12l-6-4"/>

                                </svg>

                            </div>

                            <div>

                                <strong>
                                    Konsultasi Telemedicine
                                </strong>

                                <small>
                                    Kelola jadwal dan
                                    sesi konsultasi warga.
                                </small>

                            </div>

                        </div>

                        {{-- RIWAYAT PASIEN --}}

                        <div class="login-feature-item">

                            <div class="login-feature-icon">

                                <svg width="23"
                                     height="23"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    <circle cx="12"
                                            cy="12"
                                            r="9"/>

                                    <path d="M12 7v5l4 2"/>

                                </svg>

                            </div>

                            <div>

                                <strong>
                                    Riwayat Pasien
                                </strong>

                                <small>
                                    Akses dokumentasi
                                    penanganan sesuai
                                    kewenangan dokter.
                                </small>

                            </div>

                        </div>

                    </div>

                    <div class="login-portal-note">

                        Portal demonstrasi akademik.
                        Gunakan akun dan data sintetis.

                    </div>

                </aside>

            </div>

        </section>

    </div>

    {{-- =====================================
         LOGO POJOK KIRI BAWAH
         ===================================== --}}

    <div class="login-bottom-section">

        <img
            src="{{ asset('images/dokter/logo-sehati.png') }}"
            alt="Logo SEHATI"
            class="login-footer-logo">

    </div>

    <footer class="login-footer">

        © 2026 SEHATI — Smart Telehealth Kiosk
        Berbasis IoT untuk Skrining Kesehatan Mandiri
        di Posyandu Pedesaan

    </footer>

</div>

{{-- =========================================
     JAVASCRIPT LOGIN
     ========================================= --}}

<script>

(() => {

    const password =
        document.getElementById('doctor-password');

    const toggle =
        document.getElementById('doctor-password-toggle');

    const eyeOpen =
        document.getElementById('doctor-eye-open');

    const eyeClosed =
        document.getElementById('doctor-eye-closed');

    const form =
        document.getElementById('doctor-login-form');

    const submitButton =
        document.getElementById('doctor-login-submit');

    const submitText =
        document.getElementById('doctor-login-submit-text');

    /*
     * Show / hide password.
     */

    toggle.addEventListener('click', () => {

        const showPassword =
            password.type === 'password';

        password.type =
            showPassword ? 'text' : 'password';

        eyeOpen.hidden = showPassword;

        eyeClosed.hidden = !showPassword;

        toggle.setAttribute(
            'aria-label',
            showPassword
                ? 'Sembunyikan password'
                : 'Tampilkan password'
        );

        toggle.setAttribute(
            'aria-pressed',
            String(showPassword)
        );

    });

    /*
     * Loading state saat mengirim form login.
     * Autentikasi tetap diproses oleh Laravel.
     */

    form.addEventListener('submit', () => {

        submitButton.disabled = true;

        submitText.textContent =
            'Memproses login...';

    });

    /*
     * Mengembalikan tampilan tombol jika
     * halaman dipulihkan oleh browser.
     */

    window.addEventListener('pageshow', () => {

        submitButton.disabled = false;

        submitText.textContent =
            'Masuk ke Portal Dokter';

        password.type = 'password';

        eyeOpen.hidden = false;

        eyeClosed.hidden = true;

        toggle.setAttribute(
            'aria-label',
            'Tampilkan password'
        );

        toggle.setAttribute(
            'aria-pressed',
            'false'
        );

    });

})();

</script>

@endsection
