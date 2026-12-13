
{{-- REQ-D09: Sesi Telemedicine --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.telemedicine-styles')

@php
    $isLocal = app()->environment('local');
@endphp

<div class="doctor-dashboard doctor-review doctor-telemedicine"
     id="telemedicine-page">

    @include('dokter.partials.navbar')

    <div class="review-content">

        {{-- HEADER HALAMAN --}}
        <header class="review-page-header">

            <div class="review-breadcrumb">
                TELEMEDISIN / SIMULASI VIDEO
            </div>

            <h1>Konsultasi Dokter &amp; Warga</h1>

            <p>
                {{ auth()->user()?->name ?? 'Dokter Mitra' }}
                • Pasien belum tersedia
                • Kios Mitra SEHATI
            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}
        <div class="review-integration-note" role="status">
            Preview telemedicine menggunakan kamera dan mikrofon
            lokal. Tidak ada transmisi video atau audio kepada
            pasien. Data reservasi belum terintegrasi dengan backend.
        </div>

        <div class="telemedicine-main-grid">

            {{-- TAMPILAN KONSULTASI --}}
            <section class="review-card telemedicine-video-card">

                <h2>Tampilan Konsultasi (Simulasi)</h2>

                <div class="telemedicine-video"
                     id="video-area">

                    {{-- INDIKATOR VIDEO --}}
                    <div class="video-top-bar">

                        <span class="video-indicator">

                            <span class="video-dot"></span>

                            <span id="video-indicator-text">
                                SIMULASI VIDEO
                            </span>

                        </span>

                        <span class="video-quality">
                            DEMO
                        </span>

                    </div>

                    {{-- VIDEO WEBCAM DOKTER --}}
                    <video
                        id="local-video"
                        class="telemedicine-local-video"
                        autoplay
                        playsinline
                        muted
                        hidden
                        aria-label="Pratinjau kamera lokal dokter">
                    </video>

                    {{-- AVATAR DOKTER --}}
                    <div class="video-placeholder"
                         id="doctor-video-placeholder">

                        <div class="video-avatar">

                            <svg width="72"
                                 height="72"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.2"
                                 aria-hidden="true">

                                <circle cx="12" cy="8" r="4"/>

                                <path d="M4 22v-3a8 8 0 0 1 16 0v3"/>

                            </svg>

                        </div>

                        <strong>
                            {{ auth()->user()?->name ?? 'Dokter Mitra' }}
                        </strong>

                        <small id="doctor-video-text">
                            Kamera belum diaktifkan
                        </small>

                    </div>

                    {{-- TAMPILAN WARGA --}}
                    <div class="patient-video">

                        <div class="patient-video-avatar">

                            <svg width="40"
                                 height="40"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.5"
                                 aria-hidden="true">

                                <circle cx="12" cy="8" r="4"/>

                                <path d="M4 22v-3a8 8 0 0 1 16 0v3"/>

                            </svg>

                        </div>

                        <span>Warga • Kader</span>

                        <small>Preview kios (simulasi)</small>

                    </div>

                    {{-- INDIKATOR AUDIO --}}
                    <div class="video-audio-indicator">

                        <svg width="24"
                             height="24"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             aria-hidden="true">

                            <path d="M3 10v4M7 5v14M12 2v20M17 6v12M21 10v4"/>

                        </svg>

                        <span id="audio-indicator-text">
                            Mikrofon belum aktif
                        </span>

                    </div>

                </div>

                {{-- KONTROL VIDEO CALL --}}
                @if($isLocal)

                    <div class="telemedicine-controls">

                        {{-- MULAI KONSULTASI --}}
                        <button type="button"
                                id="start-call"
                                class="review-btn review-btn-primary">

                            Mulai Simulasi &amp; Aktifkan Kamera

                        </button>

                        {{-- MIKROFON --}}
                        <button type="button"
                                id="microphone-toggle"
                                class="telemedicine-control-btn"
                                aria-label="Aktifkan atau nonaktifkan mikrofon"
                                aria-pressed="false"
                                disabled>

                            <svg width="22"
                                 height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true">

                                <rect x="9"
                                      y="2"
                                      width="6"
                                      height="12"
                                      rx="3"/>

                                <path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M8 22h8"/>

                                <path class="device-slash"
                                      d="M3 3l18 18"/>

                            </svg>

                            <span>Mikrofon</span>

                        </button>

                        {{-- KAMERA --}}
                        <button type="button"
                                id="camera-toggle"
                                class="telemedicine-control-btn"
                                aria-label="Aktifkan atau nonaktifkan kamera"
                                aria-pressed="false"
                                disabled>

                            <svg width="22"
                                 height="22"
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

                                <path class="device-slash"
                                      d="M3 3l18 18"/>

                            </svg>

                            <span>Kamera</span>

                        </button>

                    </div>

                    {{-- INFORMASI PERANGKAT --}}
                    <div id="media-notice"
                         class="telemedicine-media-notice"
                         role="status"
                         hidden>
                    </div>

                @endif

                {{-- STATUS PANGGILAN --}}
                <div class="telemedicine-status-grid">

                    <div class="review-info-box">

                        <span>STATUS PANGGILAN</span>

                        <strong id="call-status"
                                aria-live="polite">

                            Belum dimulai

                        </strong>

                    </div>

                    <div class="review-info-box">

                        <span>DURASI</span>

                        <strong id="call-duration">
                            00:00
                        </strong>

                    </div>

                </div>

                {{-- STATUS PERANGKAT --}}
                <div class="telemedicine-device-status">

                    <span id="microphone-status">
                        Mikrofon: nonaktif
                    </span>

                    <span aria-hidden="true">•</span>

                    <span id="camera-status">
                        Kamera: nonaktif
                    </span>

                </div>

                <p class="telemedicine-simulation-note">
                    Durasi layanan terjadwal adalah 30 menit
                    per sesi. Kamera dan mikrofon menggunakan
                    perangkat lokal. Tampilan warga dan komunikasi
                    jarak jauh masih berupa simulasi.
                </p>

            </section>

            {{-- INFORMASI KLINIS PASIEN --}}
            <section class="review-card telemedicine-clinical-card">

                <h2>Informasi Klinis Selama Panggilan</h2>

                <div class="telemedicine-clinical-info">

                    <div class="review-info-box">

                        <span>PASIEN</span>

                        <strong>
                            Nama Pasien • — th
                        </strong>

                    </div>

                    <div class="review-info-box">

                        <span>HASIL PENTING</span>

                        <strong>
                            TD — / — • Nadi — bpm
                        </strong>

                    </div>

                    <div class="review-info-box">

                        <span>SATURASI &amp; SUHU</span>

                        <strong>
                            SpO₂ — % • — °C
                        </strong>

                    </div>

                </div>

                {{-- KELUHAN PASIEN --}}
                <p class="telemedicine-complaint">
                    Keluhan dan riwayat pemeriksaan pasien
                    belum tersedia.
                </p>

                {{-- ALERGI --}}
                <p class="telemedicine-allergy">
                    Alergi: Belum diketahui.
                </p>

                {{-- CATATAN KONSULTASI --}}
                <div class="review-info-box">

                    <span>CATATAN KONSULTASI</span>

                    <strong>
                        Dokumentasikan hasil konsultasi pada
                        halaman peninjauan dokter.
                    </strong>

                </div>

                <p class="telemedicine-simulation-note">
                    EWS merupakan skrining awal, bukan diagnosis.
                </p>

            </section>

        </div>

        {{-- TOMBOL NAVIGASI --}}
        <div class="review-actions">

            <a href="{{ route('dokter.appointment.index') }}"
               class="review-btn review-btn-light">

                Kembali ke Jadwal

            </a>

            <button type="button"
                    id="end-call"
                    class="review-btn telemedicine-end-btn"
                    disabled>

                Akhiri &amp; Catat Hasil Konsultasi

            </button>

            @if($isLocal)

                <a href="{{ route('dokter.review.edit') }}"
                   id="review-result"
                   class="review-btn review-btn-primary"
                   hidden>

                    Catat Hasil Peninjauan →

                </a>

            @endif

        </div>

        {{-- PESAN HASIL KONSULTASI --}}
        <div class="telemedicine-result-note"
             id="call-result"
             role="status"
             hidden>

            <strong>
                Simulasi konsultasi telah berakhir.
            </strong>

            <p>
                Kamera dan mikrofon lokal telah dihentikan.
                Lanjutkan ke halaman peninjauan untuk mengisi
                catatan dan arahan dokter.
                Tidak ada data konsultasi yang disimpan
                ke database.
            </p>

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

{{-- INTERAKSI TELEMEDICINE LOKAL --}}
@if($isLocal)

<script>

(() => {

    const page =
        document.getElementById('telemedicine-page');

    const startButton =
        document.getElementById('start-call');

    const endButton =
        document.getElementById('end-call');

    const microphoneButton =
        document.getElementById('microphone-toggle');

    const cameraButton =
        document.getElementById('camera-toggle');

    const localVideo =
        document.getElementById('local-video');

    const doctorPlaceholder =
        document.getElementById('doctor-video-placeholder');

    const mediaNotice =
        document.getElementById('media-notice');

    const callStatus =
        document.getElementById('call-status');

    const durationDisplay =
        document.getElementById('call-duration');

    const microphoneStatus =
        document.getElementById('microphone-status');

    const cameraStatus =
        document.getElementById('camera-status');

    const videoIndicatorText =
        document.getElementById('video-indicator-text');

    const audioIndicatorText =
        document.getElementById('audio-indicator-text');

    const doctorVideoText =
        document.getElementById('doctor-video-text');

    const reviewButton =
        document.getElementById('review-result');

    const resultNote =
        document.getElementById('call-result');

    let localStream = null;

    let callState = 'idle';

    let microphoneActive = false;

    let cameraActive = false;

    let startedAt = null;

    let timer = null;

    let requestVersion = 0;

    /*
     * MENAMPILKAN INFORMASI PERANGKAT
     */

    function showNotice(message, type = 'info') {

        mediaNotice.textContent = message;

        mediaNotice.dataset.type = type;

        mediaNotice.hidden = false;

    }

    function hideNotice() {

        mediaNotice.hidden = true;

        mediaNotice.textContent = '';

    }

    /*
     * TIMER KONSULTASI
     */

    function updateDuration() {

        if (startedAt === null) {

            return;

        }

        const elapsedSeconds = Math.max(
            0,
            Math.floor((Date.now() - startedAt) / 1000)
        );

        const minutes =
            Math.floor(elapsedSeconds / 60);

        const seconds =
            elapsedSeconds % 60;

        durationDisplay.textContent =
            String(minutes).padStart(2, '0') + ':' +
            String(seconds).padStart(2, '0');

    }

    /*
     * STATUS MIKROFON DAN KAMERA
     */

    function renderDevices() {

        const audioTracks =
            localStream?.getAudioTracks() ?? [];

        const videoTracks =
            localStream?.getVideoTracks() ?? [];

        const hasAudio = audioTracks.some(
            track => track.readyState === 'live'
        );

        const hasVideo = videoTracks.some(
            track => track.readyState === 'live'
        );

        microphoneActive =
            callState === 'active' &&
            hasAudio &&
            audioTracks.some(
                track =>
                    track.enabled &&
                    track.readyState === 'live'
            );

        cameraActive =
            callState === 'active' &&
            hasVideo &&
            videoTracks.some(
                track =>
                    track.enabled &&
                    track.readyState === 'live'
            );

        microphoneButton.disabled =
            callState !== 'active' || !hasAudio;

        cameraButton.disabled =
            callState !== 'active' || !hasVideo;

        microphoneButton.setAttribute(
            'aria-pressed',
            String(microphoneActive)
        );

        cameraButton.setAttribute(
            'aria-pressed',
            String(cameraActive)
        );

        microphoneButton.classList.toggle(
            'device-active',
            microphoneActive
        );

        cameraButton.classList.toggle(
            'device-active',
            cameraActive
        );

        microphoneStatus.textContent =
            microphoneActive
                ? 'Mikrofon: aktif (lokal)'
                : 'Mikrofon: nonaktif';

        cameraStatus.textContent =
            cameraActive
                ? 'Kamera: aktif (lokal)'
                : 'Kamera: nonaktif';

        /*
         * Webcam muncul ketika kamera aktif.
         * Avatar muncul ketika kamera nonaktif.
         */

        localVideo.hidden = !cameraActive;

        doctorPlaceholder.hidden = cameraActive;

        if (cameraActive && localVideo.paused) {

            localVideo.play().catch(() => {

                if (
                    callState === 'active' &&
                    cameraActive
                ) {

                    showNotice(
                        'Pratinjau video belum dapat diputar. ' +
                        'Coba nonaktifkan lalu aktifkan kamera kembali.',
                        'error'
                    );

                }

            });

        }

        if (callState === 'active') {

            audioIndicatorText.textContent =
                microphoneActive
                    ? 'Mikrofon aktif (lokal)'
                    : 'Mikrofon dinonaktifkan';

            doctorVideoText.textContent =
                cameraActive
                    ? 'Kamera lokal aktif'
                    : 'Kamera dinonaktifkan';

        } else {

            audioIndicatorText.textContent =
                callState === 'ended'
                    ? 'Simulasi audio berakhir'
                    : 'Mikrofon belum aktif';

            doctorVideoText.textContent =
                callState === 'ended'
                    ? 'Simulasi video berakhir'
                    : 'Kamera belum diaktifkan';

        }

    }

    /*
     * MENGHENTIKAN PERANGKAT MEDIA
     */

    function stopMedia() {

        if (localStream) {

            localStream.getTracks().forEach(track => {

                track.stop();

            });

        }

        localVideo.pause();

        localVideo.srcObject = null;

        localStream = null;

        microphoneActive = false;

        cameraActive = false;

    }

    /*
     * PENANGANAN ERROR PERANGKAT
     */

    function handleMediaError(error) {

        let message =
            'Kamera dan mikrofon tidak dapat diaktifkan.';

        switch (error.name) {

            case 'NotAllowedError':

            case 'PermissionDeniedError':

            case 'SecurityError':

                message =
                    'Izin kamera atau mikrofon ditolak. ' +
                    'Aktifkan izin melalui pengaturan situs browser.';

                break;

            case 'NotFoundError':

            case 'DevicesNotFoundError':

                message =
                    'Kamera atau mikrofon tidak ditemukan. ' +
                    'Pastikan perangkat tersedia dan terhubung.';

                break;

            case 'NotReadableError':

            case 'TrackStartError':

                message =
                    'Kamera atau mikrofon tidak dapat digunakan. ' +
                    'Periksa apakah perangkat sedang digunakan ' +
                    'oleh aplikasi lain.';

                break;

            case 'OverconstrainedError':

                message =
                    'Pengaturan kamera tidak didukung ' +
                    'oleh perangkat ini.';

                break;

        }

        showNotice(message, 'error');

    }

    /*
     * MEMULAI KONSULTASI DENGAN WEBCAM
     */

    startButton.addEventListener('click', async () => {

        if (callState !== 'idle') {

            return;

        }

        hideNotice();

        if (
            !window.isSecureContext ||
            !navigator.mediaDevices?.getUserMedia
        ) {

            showNotice(
                'Akses kamera membutuhkan HTTPS atau localhost ' +
                'dan browser yang mendukung media perangkat.',
                'error'
            );

            return;

        }

        callState = 'starting';

        const currentRequest = ++requestVersion;

        startButton.disabled = true;

        startButton.textContent =
            'Meminta Izin Perangkat...';

        callStatus.textContent =
            'Menunggu izin kamera dan mikrofon';

        try {

            /*
             * Mengakses kamera dan mikrofon laptop.
             */

            const stream =
                await navigator.mediaDevices.getUserMedia({

                    video: {

                        width: {
                            ideal: 1280
                        },

                        height: {
                            ideal: 720
                        },

                        facingMode: 'user'

                    },

                    audio: {

                        echoCancellation: true,

                        noiseSuppression: true

                    }

                });

            /*
             * Hentikan perangkat apabila halaman
             * ditinggalkan saat izin masih diproses.
             */

            if (
                currentRequest !== requestVersion ||
                callState !== 'starting'
            ) {

                stream.getTracks().forEach(
                    track => track.stop()
                );

                return;

            }

            localStream = stream;

            localVideo.srcObject = localStream;

            localVideo.muted = true;

            /*
             * Penanganan perangkat yang terputus.
             */

            localStream.getTracks().forEach(track => {

                track.addEventListener('ended', () => {

                    if (
                        localStream !== stream ||
                        callState !== 'active'
                    ) {

                        return;

                    }

                    renderDevices();

                    showNotice(
                        'Salah satu perangkat media terputus. ' +
                        'Akhiri sesi dan buka kembali preview ' +
                        'untuk menghubungkannya ulang.',
                        'error'
                    );

                });

            });

            /*
             * Mengaktifkan tampilan konsultasi.
             */

            callState = 'active';

            startedAt = Date.now();

            page.classList.add('call-active');

            startButton.hidden = true;

            endButton.disabled = false;

            callStatus.textContent =
                'Berlangsung (Preview Lokal)';

            videoIndicatorText.textContent =
                'KONSULTASI — PREVIEW LOKAL';

            showNotice(
                'Kamera dan mikrofon lokal telah diakses. ' +
                'Tidak ada video atau audio yang dikirim ' +
                'kepada pasien.'
            );

            renderDevices();

            updateDuration();

            timer = window.setInterval(
                updateDuration,
                1000
            );

            endButton.focus();

        } catch (error) {
            if (currentRequest !== requestVersion) {
                return;
            }

            stopMedia();
            callState = 'idle';
            startButton.disabled = false;
            startButton.textContent =
                'Coba Aktifkan Kamera Kembali';
            callStatus.textContent =
                'Perangkat belum terhubung';

            handleMediaError(error);
            renderDevices();
        }
    });

    /*
     * TOGGLE MIKROFON
     */
    microphoneButton.addEventListener('click', () => {
        if (
            callState !== 'active' ||
            !localStream
        ) {
            return;
        }

        localStream.getAudioTracks().forEach(track => {
            if (track.readyState === 'live') {
                track.enabled = !microphoneActive;
            }
        });
        renderDevices();
    });
    /*
     * TOGGLE KAMERA
     */
    cameraButton.addEventListener('click', () => {
        if (
            callState !== 'active' ||
            !localStream
        ) {
            return;
        }

        localStream.getVideoTracks().forEach(track => {
            if (track.readyState === 'live') {
                track.enabled = !cameraActive;
            }
        });

        renderDevices();

    });

    /*
     * MENGAKHIRI KONSULTASI
     */

    function finishCall(moveFocus = true) {

        if (callState !== 'active') {
            return;
        }

        updateDuration();
        window.clearInterval(timer);
        timer = null;
        callState = 'ended';

        /*
         * Menghentikan kamera dan mikrofon.
         */

        stopMedia();
        page.classList.remove('call-active');
        page.classList.add('call-ended');
        callStatus.textContent =
            'Berakhir (Preview Lokal)';
        videoIndicatorText.textContent =
            'SIMULASI KONSULTASI BERAKHIR';
        endButton.disabled = true;
        endButton.hidden = true;
        reviewButton.hidden = false;
        resultNote.hidden = false;
        hideNotice();
        renderDevices();
        if (moveFocus) {
            reviewButton.focus();
        }
    }
    endButton.addEventListener('click', () => {

        finishCall();

    });

    /*
     * Menghentikan perangkat ketika pengguna
     * meninggalkan atau me-refresh halaman.
     */

    window.addEventListener('pagehide', () => {

        requestVersion++;

        if (callState === 'active') {
            finishCall(false);
        } else if (callState === 'starting') {
            stopMedia();
            callState = 'idle';
            startButton.disabled = false;
            startButton.textContent =
                'Mulai Simulasi & Aktifkan Kamera';
            callStatus.textContent =
                'Belum dimulai';
            renderDevices();
        } else {
            stopMedia();
        }
        window.clearInterval(timer);
    });

    /*
     * INISIALISASI
     */

    renderDevices();

})();

</script>

@endif

@endsection
