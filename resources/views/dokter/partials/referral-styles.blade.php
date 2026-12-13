
<style>

/* =========================================
   SEHATI - Koordinasi Rujukan Darurat
   Screen: D10
   ========================================= */

.doctor-referral {
    --referral-primary: #087e80;
    --referral-dark: #164e4a;
    --referral-light: #e3f5f4;
    --referral-text: #173c39;
    --referral-muted: #526561;
    --referral-danger: #b8191e;
    --referral-danger-light: #fce8e7;
}

/* =========================================
   PERINGATAN DARURAT
   ========================================= */

.doctor-referral .referral-warning {
    background: var(--referral-danger-light);
    border: 1px solid #f6d3d1;
    padding: 26px 28px;
}

.doctor-referral .referral-warning h2 {
    color: var(--referral-primary);
    font-size: 19px;
    font-weight: 700;
    margin-bottom: 16px;
}

.doctor-referral .referral-warning p {
    color: var(--referral-danger);
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 12px;
}

.doctor-referral .referral-warning p:last-child {
    margin-bottom: 0;
}

/* =========================================
   PENGUKURAN KRITIS
   ========================================= */

.doctor-referral .referral-vitals {
    padding: 18px 18px 24px;
}

.doctor-referral .referral-vitals .review-vital strong {
    color: var(--referral-primary);
    font-size: clamp(22px, 2.5vw, 29px);
    font-weight: 700;
}

.doctor-referral .referral-disclaimer {
    color: var(--referral-muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 18px 0 0;
}

/* =========================================
   MAIN GRID
   ========================================= */

.doctor-referral .referral-main-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: start;
    gap: 20px;
}

.doctor-referral .referral-coordination-card,
.doctor-referral .referral-record-card {
    min-width: 0;
}

.doctor-referral .referral-info-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.doctor-referral .referral-info-list .review-info-box {
    padding: 17px 18px;
    border-radius: 14px;
}

.doctor-referral .referral-info-list .review-info-box span {
    font-size: 11px;
    color: var(--referral-muted);
}

.doctor-referral .referral-info-list .review-info-box strong {
    font-size: 15px;
    line-height: 1.5;
    color: var(--referral-text);
}

/* =========================================
   INFORMASI KOORDINASI
   ========================================= */

.doctor-referral .referral-safety-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    background: #ffffff;
    border: 1px solid #e3e9e7;
    border-radius: 14px;
    padding: 16px;
    margin-top: 20px;
}

.doctor-referral .referral-safety-note svg {
    flex-shrink: 0;
    color: var(--referral-danger);
}

.doctor-referral .referral-safety-note p {
    font-size: 12px;
    line-height: 1.7;
    color: var(--referral-muted);
    margin: 0;
}

/* =========================================
   STATUS RUJUKAN
   ========================================= */

.doctor-referral
.referral-info-list
.review-info-box
.referral-pending-status {
    color: #92400e;
}

/* =========================================
   FORMULIR CATATAN RUJUKAN
   ========================================= */

.doctor-referral .referral-fieldset {
    min-width: 0;
    padding: 0;
    margin: 14px 0 0;
    border: none;
}

.doctor-referral .review-form-group {
    padding: 14px 16px;
    margin-bottom: 14px;
    border-radius: 14px;
    background: var(--referral-light);
}

.doctor-referral .review-form-group label {
    display: block;
    font-size: 11px;
    color: var(--referral-muted);
    margin-bottom: 8px;
}

.doctor-referral .referral-input {
    width: 100%;
    min-height: 44px;
    padding: 10px 12px;
    border: 1px solid transparent;
    border-radius: 8px;
    background-color: rgba(255, 255, 255, .55);
    color: var(--referral-text);
    font-size: 14px;
    line-height: 1.6;
    transition: border-color .2s,
                background-color .2s;
}

.doctor-referral .referral-input:focus {
    background-color: #ffffff;
    border-color: var(--referral-primary);
    box-shadow: 0 0 0 3px rgba(8, 126, 128, .12);
}

.doctor-referral .referral-input::placeholder {
    color: #647773;
}

.doctor-referral textarea.referral-input {
    min-height: 90px;
    resize: vertical;
}

/* =========================================
   STATUS DRAFT CATATAN
   ========================================= */

.doctor-referral .referral-draft-status {
    color: var(--referral-primary);
    font-size: 13px;
    font-weight: 600;
    padding-top: 14px;
    margin-bottom: 0;
}

/* =========================================
   TOMBOL AKSI
   ========================================= */

.doctor-referral .referral-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 6px 0 12px;
}

.doctor-referral .referral-actions .review-btn {
    min-height: 50px;
    padding: 14px 22px;
    font-size: 13px;
    font-weight: 600;
}

.doctor-referral .referral-actions .review-btn:disabled {
    background: #80afac;
    color: #ffffff;
    cursor: not-allowed;
    opacity: .75;
}

.doctor-referral .referral-back-link {
    text-align: center;
    padding: 8px 0 20px;
}

.doctor-referral .referral-back-link a {
    color: var(--referral-muted);
    font-size: 13px;
    text-decoration: underline;
    text-underline-offset: 4px;
}

.doctor-referral .referral-back-link a:hover {
    color: var(--referral-primary);
}

/* =========================================
   LOGO POJOK KIRI BAWAH
   ========================================= */

.doctor-referral .review-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
}

.doctor-referral .review-bottom-section
.doctor-bottom-brand {
    align-items: flex-start;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 991px) {

    .doctor-referral .referral-main-grid {
        grid-template-columns: 1fr;
    }

    .doctor-referral .referral-vitals {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .doctor-referral .referral-warning {
        padding: 20px;
        border-radius: 20px;
    }

    .doctor-referral .referral-warning h2 {
        font-size: 16px;
        line-height: 1.5;
    }

    .doctor-referral .referral-warning p {
        font-size: 13px;
    }

    .doctor-referral .referral-vitals {
        padding: 12px 0;
        gap: 20px;
    }

    .doctor-referral .referral-info-list .review-info-box {
        padding: 14px;
    }

    .doctor-referral .referral-actions {
        flex-direction: column;
    }

    .doctor-referral .referral-actions .review-btn {
        width: 100%;
    }

    .doctor-referral .referral-safety-note {
        padding: 12px;
    }

}

</style>
