
<style>

/* =========================================
   SEHATI - Resume Medis Kunjungan
   Screen: D12
   ========================================= */

.doctor-history-detail {
    --resume-primary: #087e80;
    --resume-dark: #164e4a;
    --resume-light: #e3f5f4;
    --resume-text: #173c39;
    --resume-muted: #526561;
    --resume-danger: #b8191e;
    --resume-danger-light: #fce8e7;
}

/* =========================================
   SECTION HEADER
   ========================================= */

.doctor-history-detail .resume-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.doctor-history-detail .resume-section-header h2 {
    margin: 0;
}

/* =========================================
   IDENTITAS DAN INFORMASI KUNJUNGAN
   ========================================= */

.doctor-history-detail .resume-identity-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.doctor-history-detail .resume-identity-grid
.review-info-box {
    min-width: 0;
    min-height: 76px;
    justify-content: center;
    padding: 16px 18px;
    border-radius: 14px;
}

.doctor-history-detail .resume-identity-grid
.review-info-box span {
    font-size: 11px;
    color: var(--resume-muted);
}

.doctor-history-detail .resume-identity-grid
.review-info-box strong {
    font-size: 15px;
    font-weight: 600;
    color: var(--resume-text);
    line-height: 1.6;
    overflow-wrap: anywhere;
}

/* =========================================
   STATUS EWS
   ========================================= */

.doctor-history-detail .resume-ews-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 16px;
    border-radius: 24px;
    font-size: 12px;
    font-weight: 600;
}

.doctor-history-detail .resume-ews-yellow {
    background: #fff3c4;
    color: #856000;
}

.doctor-history-detail .resume-ews-red {
    background: #fbd9d6;
    color: var(--resume-danger);
}

.doctor-history-detail .resume-identity-grid
.resume-status-green {
    color: var(--resume-primary);
}

.doctor-history-detail .resume-identity-grid
.resume-status-red {
    color: var(--resume-danger);
}

/* =========================================
   PERINGATAN RUJUKAN
   ========================================= */

.doctor-history-detail .resume-warning {
    background: var(--resume-danger-light);
    border: 1px solid #f6d3d1;
    border-radius: 24px;
    padding: 24px 28px;
    margin-bottom: 24px;
}

.doctor-history-detail .resume-warning h2 {
    color: var(--resume-danger);
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 14px;
}

.doctor-history-detail .resume-warning p {
    color: var(--resume-danger);
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 10px;
}

.doctor-history-detail .resume-warning p:last-child {
    margin-bottom: 0;
}

/* =========================================
   DATA PEMERIKSAAN
   ========================================= */

.doctor-history-detail .resume-vitals {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 18px;
    padding: 18px 18px 28px;
}

.doctor-history-detail .resume-vitals
.review-vital span {
    font-size: 12px;
    color: var(--resume-muted);
}

.doctor-history-detail .resume-vitals
.review-vital strong {
    color: var(--resume-primary);
    font-size: clamp(20px, 2.5vw, 28px);
    font-weight: 700;
}

.doctor-history-detail .resume-vitals
.review-vital small {
    font-size: 11px;
    color: var(--resume-muted);
}

/* =========================================
   KELUHAN DAN ALERGI
   ========================================= */

.doctor-history-detail .resume-complaint {
    margin: 4px 0 14px;
    color: var(--resume-text);
    font-size: 14px;
    line-height: 1.7;
}

.doctor-history-detail .resume-complaint strong {
    font-weight: 600;
}

.doctor-history-detail .resume-complaint p {
    display: inline;
    margin: 0;
}

.doctor-history-detail .resume-allergy {
    color: var(--resume-danger);
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 14px;
}

.doctor-history-detail .resume-disclaimer {
    color: var(--resume-muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 18px 0 0;
}

/* =========================================
   CATATAN DOKTER
   ========================================= */

.doctor-history-detail .resume-doctor-note {
    margin-bottom: 18px;
}

.doctor-history-detail .resume-doctor-note span {
    display: block;
    color: var(--resume-muted);
    font-size: 11px;
    font-weight: 500;
    margin-bottom: 8px;
}

.doctor-history-detail .resume-doctor-note p {
    color: var(--resume-text);
    font-size: 14px;
    line-height: 1.8;
    margin: 0;
}

.doctor-history-detail .resume-note-status {
    color: var(--resume-primary);
    font-size: 13px;
    font-weight: 500;
    line-height: 1.7;
    margin-bottom: 18px;
}

/* =========================================
   TINDAK LANJUT
   ========================================= */

.doctor-history-detail .resume-follow-up-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    max-width: 460px;
}

.doctor-history-detail .resume-follow-up-grid
.review-info-box {
    padding: 18px;
}

.doctor-history-detail .resume-follow-up-grid
.review-info-box strong {
    font-size: 14px;
    line-height: 1.7;
}

/* =========================================
   RIWAYAT PELAYANAN TAMBAHAN
   ========================================= */

.doctor-history-detail .resume-service-card {
    border: 1px solid #e3efed;
}

.doctor-history-detail .resume-referral-action {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
}

.doctor-history-detail .resume-referral-btn {
    background: var(--resume-danger);
    color: #ffffff;
}

.doctor-history-detail .resume-referral-btn:hover {
    background: #991b1b;
    color: #ffffff;
}

/* =========================================
   EMPTY STATE
   ========================================= */

.doctor-history-detail .resume-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 16px;
    min-height: 280px;
    padding: 40px 24px;
    text-align: center;
}

.doctor-history-detail .resume-empty svg {
    color: var(--resume-primary);
}

.doctor-history-detail .resume-empty h2 {
    margin: 0;
    color: var(--resume-dark);
    font-size: 20px;
}

.doctor-history-detail .resume-empty p {
    max-width: 420px;
    color: var(--resume-muted);
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   TOMBOL NAVIGASI
   ========================================= */

.doctor-history-detail .resume-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 14px;
    padding: 4px 0 24px;
}

.doctor-history-detail .resume-actions .review-btn {
    min-height: 50px;
    padding: 14px 24px;
}

/* =========================================
   LOGO POJOK KIRI BAWAH
   ========================================= */

.doctor-history-detail .review-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
}

.doctor-history-detail .review-bottom-section
.doctor-bottom-brand {
    align-items: flex-start;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 991px) {

    .doctor-history-detail .resume-identity-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .doctor-history-detail .resume-vitals {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .doctor-history-detail .resume-identity-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .doctor-history-detail .resume-identity-grid
    .review-info-box {
        min-height: 68px;
        padding: 14px 16px;
    }

    .doctor-history-detail .resume-vitals {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 12px 0 24px;
        gap: 22px;
    }

    .doctor-history-detail .resume-warning {
        padding: 20px;
        border-radius: 20px;
    }

    .doctor-history-detail .resume-section-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .doctor-history-detail .resume-actions {
        flex-direction: column;
    }

    .doctor-history-detail .resume-actions .review-btn {
        width: 100%;
    }

    .doctor-history-detail .resume-referral-btn {
        width: 100%;
    }

    .doctor-history-detail .resume-follow-up-grid {
        max-width: 100%;
    }

}

</style>
