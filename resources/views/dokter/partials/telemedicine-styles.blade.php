
<style>

/* =========================================
   SEHATI - Sesi Telemedicine
   Screen: D09
   Revisi Kamera dan Mikrofon Lokal
   ========================================= */

.doctor-telemedicine {
    --telemedicine-primary: #087e80;
    --telemedicine-dark: #164e4a;
    --telemedicine-light: #e3f5f4;
    --telemedicine-danger: #b8191e;
    --telemedicine-muted: #526561;
}

.doctor-telemedicine [hidden] {
    display: none !important;
}

/* =========================================
   MAIN GRID
   ========================================= */

.doctor-telemedicine .telemedicine-main-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr)
                           minmax(0, 1fr);
    align-items: center;
    gap: 20px;
}

.doctor-telemedicine .telemedicine-video-card,
.doctor-telemedicine .telemedicine-clinical-card {
    min-width: 0;
}

/* =========================================
   AREA VIDEO CALL
   ========================================= */

.doctor-telemedicine .telemedicine-video {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 10;
    min-height: 300px;
    overflow: hidden;
    isolation: isolate;
    border-radius: 24px;
    background: linear-gradient(
        135deg,
        #164e4a 0%,
        #236b68 50%,
        #0e3d3a 100%
    );
    color: #ffffff;
    margin-bottom: 18px;
}

/* =========================================
   VIDEO WEBCAM DOKTER
   ========================================= */

.doctor-telemedicine .telemedicine-local-video {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    background: #102e2c;
    transform: scaleX(-1);
    z-index: 0;
}

/* =========================================
   INDIKATOR VIDEO
   ========================================= */

.doctor-telemedicine .video-top-bar {
    position: absolute;
    top: 12px;
    left: 12px;
    right: 12px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    z-index: 3;
}

.doctor-telemedicine .video-indicator,
.doctor-telemedicine .video-quality {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(0, 0, 0, .6);
    padding: 7px 10px;
    border-radius: 20px;
    color: #ffffff;
    font-size: 10px;
    font-weight: 600;
}

.doctor-telemedicine .video-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #94a3b8;
    flex-shrink: 0;
}

.doctor-telemedicine.call-active .video-dot {
    background: #4ade80;
}

/* =========================================
   AVATAR DOKTER
   ========================================= */

.doctor-telemedicine .video-placeholder {
    position: absolute;
    inset: 45px 0 50px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    text-align: center;
    padding: 12px 24px;
    z-index: 1;
}

.doctor-telemedicine .video-avatar {
    display: grid;
    place-items: center;
    width: 112px;
    height: 112px;
    flex-shrink: 0;
    background: rgba(255, 255, 255, .13);
    border: 2px solid rgba(255, 255, 255, .2);
    border-radius: 50%;
    color: #d4f2ee;
    margin-bottom: 8px;
}

.doctor-telemedicine .video-placeholder strong {
    color: #ffffff;
    font-size: 17px;
    font-weight: 600;
}

.doctor-telemedicine .video-placeholder small {
    color: #cce6e2;
    font-size: 12px;
}

/* =========================================
   VIDEO WARGA - PICTURE IN PICTURE
   ========================================= */

.doctor-telemedicine .patient-video {
    position: absolute;
    right: 12px;
    bottom: 12px;
    width: 30%;
    min-width: 105px;
    max-width: 170px;
    padding: 12px 8px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    background: #275a57;
    border: 2px solid #d4ece7;
    border-radius: 16px;
    text-align: center;
    z-index: 3;
}

.doctor-telemedicine .patient-video-avatar {
    display: grid;
    place-items: center;
    width: 54px;
    height: 54px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .13);
    color: #d4f2ee;
}

.doctor-telemedicine .patient-video span {
    font-size: 11px;
    font-weight: 600;
}

.doctor-telemedicine .patient-video small {
    font-size: 10px;
    color: #cce6e2;
}

/* =========================================
   INDIKATOR AUDIO
   ========================================= */

.doctor-telemedicine .video-audio-indicator {
    position: absolute;
    left: 12px;
    bottom: 12px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    max-width: calc(70% - 30px);
    padding: 9px 12px;
    background: rgba(0, 0, 0, .6);
    border-radius: 18px;
    font-size: 11px;
    color: #d4f2ee;
    z-index: 3;
}

.doctor-telemedicine .video-audio-indicator svg {
    flex-shrink: 0;
    color: #8ce5d8;
}

/* =========================================
   KONTROL VIDEO CALL
   ========================================= */

.doctor-telemedicine .telemedicine-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-bottom: 20px;
}

.doctor-telemedicine .telemedicine-control-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 46px;
    padding: 10px 15px;
    border: 1px solid #d5e8e5;
    border-radius: 12px;
    background: #ffffff;
    color: var(--telemedicine-muted);
    font-size: 12px;
    font-weight: 600;
    transition: background-color .2s;
}

/* Perangkat aktif */

.doctor-telemedicine
.telemedicine-control-btn.device-active {
    background: var(--telemedicine-primary);
    border-color: var(--telemedicine-primary);
    color: #ffffff;
}

/* Ikon coret saat perangkat nonaktif */

.doctor-telemedicine
.telemedicine-control-btn .device-slash {
    display: block;
}

.doctor-telemedicine
.telemedicine-control-btn.device-active .device-slash {
    display: none;
}

/* Hover */

.doctor-telemedicine
.telemedicine-control-btn:hover:not(:disabled) {
    border-color: var(--telemedicine-primary);
}

/* Disabled */

.doctor-telemedicine
.telemedicine-control-btn:disabled {
    cursor: not-allowed;
    opacity: .5;
}

.doctor-telemedicine #start-call:disabled {
    opacity: .65;
    cursor: wait;
}

/* =========================================
   INFORMASI PERANGKAT
   ========================================= */

.doctor-telemedicine .telemedicine-media-notice {
    padding: 14px 16px;
    margin-bottom: 18px;
    border-radius: 12px;
    background: #e3f5f4;
    color: #164e4a;
    border: 1px solid #c6e2dd;
    font-size: 12px;
    line-height: 1.7;
}

.doctor-telemedicine
.telemedicine-media-notice[data-type="error"] {
    background: #fef2f2;
    color: #b91c1c;
    border-color: #fecaca;
}

/* =========================================
   STATUS PANGGILAN
   ========================================= */

.doctor-telemedicine .telemedicine-status-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}

.doctor-telemedicine #call-duration {
    font-variant-numeric: tabular-nums;
}

.doctor-telemedicine .telemedicine-device-status {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    color: var(--telemedicine-primary);
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 12px;
}

.doctor-telemedicine .telemedicine-simulation-note {
    color: var(--telemedicine-muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 12px 0 0;
}

/* =========================================
   INFORMASI KLINIS PASIEN
   ========================================= */

.doctor-telemedicine .telemedicine-clinical-info {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin-bottom: 18px;
}

.doctor-telemedicine .telemedicine-clinical-card
.review-info-box {
    padding: 16px 18px;
}

.doctor-telemedicine .telemedicine-complaint {
    color: #173c39;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 12px;
}

.doctor-telemedicine .telemedicine-allergy {
    color: var(--telemedicine-danger);
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 16px;
}

/* =========================================
   TOMBOL AKHIRI KONSULTASI
   ========================================= */

.doctor-telemedicine .telemedicine-end-btn {
    background: var(--telemedicine-danger);
    color: #ffffff;
}

.doctor-telemedicine
.telemedicine-end-btn:hover:not(:disabled) {
    background: #991b1b;
    color: #ffffff;
}

.doctor-telemedicine .telemedicine-end-btn:disabled {
    background: #dca5a5;
    cursor: not-allowed;
}

/* =========================================
   PESAN HASIL KONSULTASI
   ========================================= */

.doctor-telemedicine .telemedicine-result-note {
    padding: 18px 22px;
    margin-bottom: 24px;
    background: var(--telemedicine-light);
    border-radius: 16px;
    border: 1px solid #c6e2dd;
    color: var(--telemedicine-dark);
}

.doctor-telemedicine
.telemedicine-result-note strong {
    display: block;
    font-size: 15px;
    margin-bottom: 8px;
}

.doctor-telemedicine .telemedicine-result-note p {
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
}

.doctor-telemedicine.call-ended .telemedicine-video {
    background: #334d4a;
}

/* =========================================
   LOGO POJOK KIRI BAWAH
   ========================================= */

.doctor-telemedicine .review-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
}

.doctor-telemedicine .review-bottom-section
.doctor-bottom-brand {
    align-items: flex-start;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 991px) {

    .doctor-telemedicine .telemedicine-main-grid {
        grid-template-columns: 1fr;
    }

    .doctor-telemedicine .telemedicine-video {
        min-height: 350px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .doctor-telemedicine .telemedicine-video {
        min-height: 300px;
        border-radius: 18px;
    }

    .doctor-telemedicine .video-avatar {
        width: 86px;
        height: 86px;
    }

    .doctor-telemedicine .video-avatar svg {
        width: 52px;
        height: 52px;
    }

    .doctor-telemedicine .video-placeholder {
        inset: 45px 0 80px;
    }

    .doctor-telemedicine .video-placeholder strong {
        font-size: 14px;
    }

    .doctor-telemedicine .patient-video {
        min-width: 95px;
        padding: 8px;
    }

    .doctor-telemedicine .patient-video-avatar {
        width: 38px;
        height: 38px;
    }

    .doctor-telemedicine .patient-video-avatar svg {
        width: 26px;
        height: 26px;
    }

    .doctor-telemedicine .video-audio-indicator {
        font-size: 10px;
        padding: 8px;
    }

    .doctor-telemedicine .telemedicine-status-grid {
        grid-template-columns: 1fr;
    }

    .doctor-telemedicine .telemedicine-controls {
        gap: 8px;
    }

    .doctor-telemedicine .telemedicine-control-btn {
        flex: 1;
    }

    .doctor-telemedicine #start-call {
        width: 100%;
    }

}

</style>
