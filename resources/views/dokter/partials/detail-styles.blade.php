
<style>

/* =========================================
   SEHATI - Detail Triase Dokter
   Screen: D04 & D05
   ========================================= */

.doctor-detail {
    --detail-dark: #034b53;
    --detail-teal: #0e766e;
    --detail-light: #e3f5f4;
    --detail-red: #b8191e;
    --detail-red-light: #fbd9d6;
    --detail-yellow: #997700;
    --detail-yellow-light: #fff3c4;
}

/* Main content */

.doctor-detail .detail-content {
    padding: 50px 24px 30px;
    background: linear-gradient(
        180deg,
        #ffffff 0%,
        #e7faf9 25%,
        #e7faf9 85%,
        #ffffff 100%
    );
}

.doctor-detail .detail-preview-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 12px 16px;
    margin-bottom: 20px;
    border: 1px solid #dce9e6;
    border-radius: 12px;
    background: #f3f8f7;
    font-size: 12px;
    color: #526561;
}

/* Patient identity */

.doctor-detail .detail-patient-card {
    display: flex;
    align-items: center;
    gap: 24px;
    padding: 28px 36px;
    margin-bottom: 24px;
    background: white;
    border-radius: 32px;
    box-shadow: 0 12px 25px rgba(3, 75, 83, .06);
}

.doctor-detail .detail-avatar {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: var(--detail-light);
    color: var(--detail-dark);
}

.doctor-detail .detail-patient-name {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 8px;
}

.doctor-detail .detail-patient-name h1 {
    margin: 0;
    font-family: Georgia, serif;
    font-size: 30px;
    font-weight: 700;
    color: var(--detail-dark);
}

.doctor-detail .detail-identity-line {
    margin: 8px 0 0;
    font-size: 13px;
    color: #526561;
}

/* Tags */

.doctor-detail .detail-tag {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 30px;
    background: var(--detail-light);
    color: var(--detail-dark);
    font-size: 11px;
    font-weight: 600;
}

.doctor-detail .tag-red {
    background: var(--detail-red-light);
    color: var(--detail-red);
}

.doctor-detail .detail-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 14px;
}

/* Two-column grid */

.doctor-detail .detail-grid {
    display: grid;
    grid-template-columns: minmax(0, 58fr)
                           minmax(0, 42fr);
    gap: 24px;
    align-items: start;
}

.doctor-detail .detail-column {
    display: flex;
    flex-direction: column;
    gap: 20px;
    min-width: 0;
}

.doctor-detail .detail-card {
    padding: 26px;
    background: white;
    border-radius: 32px;
    box-shadow: 0 12px 25px rgba(3, 75, 83, .06);
}

.doctor-detail .detail-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 24px;
}

.doctor-detail .detail-card-header h2 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    font-size: 19px;
    font-weight: 700;
    color: var(--detail-dark);
}

.doctor-detail .detail-title-icon {
    display: inline-grid;
    place-items: center;
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--detail-light);
    color: var(--detail-dark);
    font-size: 20px;
}

/* Vital signs */

.doctor-detail .detail-vital-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.doctor-detail .detail-vital {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 8px;
    min-height: 112px;
    padding: 16px;
    border-radius: 24px;
    background: var(--detail-light);
}

.doctor-detail .detail-vital span {
    font-size: 12px;
    color: #354c49;
}

.doctor-detail .detail-vital strong {
    color: var(--detail-dark);
    font-size: clamp(20px, 2.3vw, 32px);
    font-weight: 800;
    line-height: 1.2;
}

.doctor-detail .detail-vital small {
    color: #526561;
    font-size: 11px;
}

.doctor-detail .detail-vital-wide {
    grid-column: span 2;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.doctor-detail .detail-vital-wide span {
    display: block;
    margin-bottom: 8px;
}

.doctor-detail .detail-vital-wide .detail-weight {
    font-size: 20px;
}

.doctor-detail .detail-bmi {
    text-align: right;
}

.doctor-detail .detail-bmi strong {
    font-size: 24px;
}

/* Information panels */

.doctor-detail .detail-info-panel {
    padding: 16px;
    margin-bottom: 14px;
    border-radius: 20px;
    background: var(--detail-light);
}

.doctor-detail .detail-info-panel:last-child {
    margin-bottom: 0;
}

.doctor-detail .detail-info-panel h3 {
    margin: 0 0 6px;
    font-size: 13px;
    font-weight: 700;
    color: var(--detail-dark);
}

.doctor-detail .detail-info-panel p {
    margin: 0;
    font-size: 13px;
    line-height: 1.7;
    color: #354c49;
}

.doctor-detail .detail-info-panel small {
    font-size: 11px;
    color: #526561;
}

.doctor-detail .detail-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 14px;
}

/* D04: Telemedicine */

.doctor-detail .telemedicine-card {
    background: linear-gradient(
        145deg,
        #ffffff 50%,
        #e3f5f4 100%
    );
}

.doctor-detail .detail-triage-label {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #856000;
    font-size: 11px;
    font-weight: 700;
}

.doctor-detail .detail-triage-label i {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #eab308;
}

.doctor-detail .detail-tele-title {
    margin: 24px 0 10px;
    font-family: Georgia, serif;
    font-size: 25px;
    color: var(--detail-dark);
}

.doctor-detail .detail-description {
    color: #526561;
    font-size: 13px;
    line-height: 1.7;
}

.doctor-detail .detail-video-status {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    margin: 16px 0 10px;
    border-radius: 50px;
    background: white;
}

.doctor-detail .detail-video-status strong,
.doctor-detail .detail-video-status small {
    display: block;
    font-size: 12px;
}

.doctor-detail .detail-video-status small {
    color: #526561;
}

.doctor-detail .detail-history-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}

.doctor-detail .detail-history-grid .detail-info-panel {
    margin: 0;
}

/* D05: Emergency */

.doctor-detail .detail-emergency-banner {
    padding: 24px 18px;
    margin-bottom: 22px;
    border-radius: 28px;
    text-align: center;
    background: var(--detail-red);
    color: white;
    box-shadow: 0 10px 20px rgba(184, 25, 30, .14);
}

.doctor-detail .detail-emergency-banner h2 {
    margin: 0 0 10px;
    font-size: 19px;
    line-height: 1.5;
    font-weight: 700;
}

.doctor-detail .detail-emergency-banner p {
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
}

/* Buttons */

.doctor-detail .detail-action {
    width: 100%;
    min-height: 44px;
    padding: 12px 18px;
    border: none;
    border-radius: 50px;
    background: var(--detail-dark);
    color: white;
    font-size: 13px;
    font-weight: 600;
}

.doctor-detail .detail-info-panel .detail-action {
    margin-top: 14px;
}

.doctor-detail .detail-action:disabled,
.doctor-detail .detail-review-btn:disabled {
    opacity: .65;
    cursor: not-allowed;
}

.doctor-detail .detail-action-note {
    text-align: center;
    font-size: 11px;
    color: #526561;
    margin: 8px 0 0;
}

/* Bottom section and logo */

.doctor-detail .detail-bottom-section {
    display: grid;
    grid-template-columns: minmax(0, 58fr)
                           minmax(0, 42fr);
    align-items: start;
    gap: 24px;
    padding: 30px 36px 45px;
}

.doctor-detail .detail-bottom-section .doctor-bottom-brand {
    align-items: flex-start;
    justify-content: flex-start;
}

.doctor-detail .detail-bottom-section .doctor-footer-logo {
    display: block;
    width: 170px;
    height: auto;
    object-fit: contain;
}

.doctor-detail .detail-review-btn {
    justify-self: center;
    min-height: 44px;
    padding: 14px 30px;
    border: none;
    border-radius: 14px;
    background: var(--detail-dark);
    color: white;
    font-size: 13px;
    font-weight: 600;
}

/* Responsive */

@media (max-width: 991px) {

    .doctor-detail .detail-grid {
        grid-template-columns: 1fr;
    }

    .doctor-detail .detail-content {
        padding: 28px 16px;
    }

}

@media (max-width: 575px) {

    .doctor-detail .detail-patient-card {
        padding: 20px;
        gap: 16px;
        border-radius: 24px;
    }

    .doctor-detail .detail-avatar {
        width: 56px;
        height: 56px;
    }

    .doctor-detail .detail-patient-name h1 {
        font-size: 24px;
    }

    .doctor-detail .detail-card {
        padding: 18px;
        border-radius: 24px;
    }

    .doctor-detail .detail-vital-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .doctor-detail .detail-vital {
        padding: 12px;
    }

    .doctor-detail .detail-history-grid {
        grid-template-columns: 1fr;
    }

    .doctor-detail .detail-bottom-section {
        grid-template-columns: 1fr;
        padding: 24px 20px;
    }

    .doctor-detail .detail-bottom-section .doctor-footer-logo {
        width: 120px;
    }

    .doctor-detail .detail-review-btn {
        justify-self: stretch;
    }

}
.doctor-detail a.detail-review-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    color: #ffffff;
}

.doctor-detail a.detail-review-btn:hover {
    background: #0e766e;
    color: #ffffff;
}

/* Kelompok tombol aksi detail pemeriksaan */

.doctor-detail .detail-action-group {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: 100%;
}

.doctor-detail .detail-action-group .detail-review-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    text-align: center;
    text-decoration: none;
}

.doctor-detail .detail-action-group .detail-referral-btn {
    background: #b8191e;
    color: #ffffff;
}

.doctor-detail .detail-action-group .detail-referral-btn:hover {
    background: #991b1b;
    color: #ffffff;
}

@media (max-width: 575px) {

    .doctor-detail .detail-action-group {
        flex-direction: column;
    }

    .doctor-detail .detail-action-group .detail-review-btn {
        width: 100%;
    }

}
</style>
