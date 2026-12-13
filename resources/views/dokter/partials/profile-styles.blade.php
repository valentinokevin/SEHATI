
<style>

/* =========================================
   SEHATI - Edit Profil Dokter
   Screen: D13
   ========================================= */

.doctor-profile {
    --profile-primary: #087e80;
    --profile-dark: #164e4a;
    --profile-light: #e3f5f4;
    --profile-text: #173c39;
    --profile-muted: #526561;
    --profile-danger: #b8191e;
}

.doctor-profile [hidden] {
    display: none !important;
}

/* =========================================
   IDENTITAS DOKTER
   ========================================= */

.doctor-profile .profile-identity-header {
    display: flex;
    align-items: center;
    gap: 22px;
    padding: 8px 0 20px;
}

.doctor-profile .profile-avatar {
    display: grid;
    place-items: center;
    width: 94px;
    height: 94px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #d5eeeb;
    color: var(--profile-dark);
    border: 3px solid #ffffff;
}

.doctor-profile .profile-identity-text {
    min-width: 0;
}

.doctor-profile .profile-identity-text h2 {
    margin: 0 0 8px;
    color: var(--profile-dark);
    font-family: Georgia, serif;
    font-size: 24px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.doctor-profile .profile-identity-text p {
    margin: 0 0 12px;
    font-size: 14px;
    color: var(--profile-muted);
    overflow-wrap: anywhere;
}

.doctor-profile .profile-role {
    display: inline-flex;
    align-items: center;
    padding: 7px 14px;
    border-radius: 20px;
    background: var(--profile-light);
    color: var(--profile-primary);
    font-size: 12px;
    font-weight: 600;
}

.doctor-profile .profile-divider {
    height: 1px;
    background: #d5e8e5;
    margin: 6px 0 26px;
}

/* =========================================
   INFORMASI PROFESI
   ========================================= */

.doctor-profile .profile-information-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.doctor-profile .profile-info-box {
    min-width: 0;
    min-height: 78px;
    justify-content: center;
    padding: 18px 20px;
    border-radius: 14px;
}

.doctor-profile .profile-info-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}

.doctor-profile .profile-info-label span {
    font-size: 11px;
    font-weight: 500;
    color: var(--profile-muted);
}

.doctor-profile .profile-info-label svg {
    flex-shrink: 0;
    color: #647773;
}

.doctor-profile .profile-info-box strong {
    color: var(--profile-text);
    font-size: 15px;
    font-weight: 600;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

/* =========================================
   INFORMASI VERIFIKASI
   ========================================= */

.doctor-profile .profile-verification-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px 18px;
    margin-top: 20px;
    background: #ffffff;
    border: 1px solid #dce9e6;
    border-radius: 14px;
}

.doctor-profile .profile-verification-note svg {
    flex-shrink: 0;
    color: var(--profile-primary);
}

.doctor-profile .profile-verification-note p {
    color: var(--profile-muted);
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   FORMULIR PROFIL
   ========================================= */

.doctor-profile .profile-description {
    font-size: 13px;
    line-height: 1.7;
    color: var(--profile-muted);
    margin-bottom: 20px;
}

.doctor-profile .profile-fieldset {
    min-width: 0;
    padding: 0;
    margin: 0;
    border: none;
}

.doctor-profile .profile-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.doctor-profile .profile-form-grid .review-form-group {
    min-width: 0;
    margin: 0;
    padding: 18px 20px;
    background: var(--profile-light);
    border-radius: 14px;
}

.doctor-profile .profile-wide {
    grid-column: 1 / -1;
}

.doctor-profile .review-form-group label {
    display: block;
    margin-bottom: 10px;
    font-size: 11px;
    font-weight: 500;
    color: var(--profile-muted);
}

/* Input */

.doctor-profile .profile-input {
    width: 100%;
    min-height: 46px;
    padding: 12px 14px;
    background: rgba(255, 255, 255, .55);
    border: 1px solid transparent;
    border-radius: 10px;
    color: var(--profile-text);
    font-size: 14px;
    line-height: 1.7;
    transition: border-color .2s;
}

.doctor-profile .profile-input:focus {
    background: #ffffff;
    border-color: var(--profile-primary);
    box-shadow: 0 0 0 3px rgba(8, 126, 128, .12);
}

.doctor-profile .profile-input::placeholder {
    color: #647773;
}

.doctor-profile textarea.profile-input {
    min-height: 100px;
    resize: vertical;
}

.doctor-profile .profile-form-note {
    color: var(--profile-muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 18px 0 0;
}

.doctor-profile .profile-draft-notice {
    margin-top: 16px;
    padding: 14px 16px;
    border-radius: 12px;
    background: #fff3c4;
    color: #856000;
    font-size: 13px;
}

/* =========================================
   INFORMASI JADWAL
   ========================================= */

.doctor-profile .profile-schedule-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.doctor-profile .profile-schedule-grid .review-info-box {
    padding: 18px 20px;
}

.doctor-profile .profile-schedule-card .review-btn {
    margin-top: 20px;
    min-height: 46px;
}

/* =========================================
   TOMBOL AKSI
   ========================================= */

.doctor-profile .profile-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 14px;
    padding: 8px 0 24px;
}

.doctor-profile .profile-actions .review-btn {
    min-height: 50px;
    padding: 14px 28px;
}

.doctor-profile .profile-actions
.review-btn:disabled {
    background: #80afac;
    color: #ffffff;
    cursor: not-allowed;
}

/* =========================================
   LOGO DAN LOGOUT
   ========================================= */

.doctor-profile .profile-bottom-section {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 30px 36px 45px;
}

.doctor-profile .profile-bottom-section
.doctor-bottom-brand {
    align-items: flex-start;
}

.doctor-profile .profile-bottom-section
.doctor-footer-logo {
    display: block;
    width: 170px;
    height: auto;
}

.doctor-profile .profile-logout-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 48px;
    padding: 12px 22px;
    background: #ffffff;
    color: var(--profile-danger);
    border: 1px solid var(--profile-danger);
    border-radius: 12px;
    font-size: 14px;
    font-weight: 600;
    transition: background-color .2s;
}

.doctor-profile .profile-logout-btn:hover {
    background: #fce8e7;
}

/* =========================================
   MODAL KONFIRMASI LOGOUT
   ========================================= */

.doctor-profile-modal .modal-dialog {
    max-width: 440px;
}

.doctor-profile-modal .modal-content {
    border: none;
    border-radius: 24px;
    box-shadow: 0 12px 40px rgba(0, 0, 0, .12);
}

.doctor-profile-modal .modal-body {
    padding: 32px;
    text-align: center;
}

.doctor-profile-modal .profile-modal-icon {
    display: grid;
    place-items: center;
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: #fce8e7;
    color: #b8191e;
    margin: 0 auto 20px;
}

.doctor-profile-modal h2 {
    color: #164e4a;
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 14px;
}

.doctor-profile-modal p {
    color: #526561;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 24px;
}

.doctor-profile-modal .profile-modal-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.doctor-profile-modal .profile-modal-cancel,
.doctor-profile-modal .profile-modal-confirm {
    min-height: 46px;
    padding: 12px 18px;
    border: none;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 600;
}

.doctor-profile-modal .profile-modal-cancel {
    background: #e3f5f4;
    color: #164e4a;
}

.doctor-profile-modal .profile-modal-confirm {
    background: #b8191e;
    color: #ffffff;
}

.doctor-profile-modal .profile-modal-cancel:hover {
    background: #cce8e5;
}

.doctor-profile-modal .profile-modal-confirm:hover {
    background: #991b1b;
}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .doctor-profile .profile-identity-header {
        gap: 14px;
    }

    .doctor-profile .profile-avatar {
        width: 70px;
        height: 70px;
    }

    .doctor-profile .profile-avatar svg {
        width: 36px;
        height: 36px;
    }

    .doctor-profile .profile-identity-text h2 {
        font-size: 20px;
    }

    .doctor-profile .profile-information-grid,
    .doctor-profile .profile-form-grid,
    .doctor-profile .profile-schedule-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .doctor-profile .profile-info-box {
        padding: 14px 16px;
    }

    .doctor-profile .profile-form-grid
    .review-form-group {
        padding: 14px;
    }

    .doctor-profile .profile-actions {
        flex-direction: column;
    }

    .doctor-profile .profile-actions .review-btn {
        width: 100%;
    }

    .doctor-profile .profile-bottom-section {
        flex-direction: column;
        align-items: flex-start;
        padding: 24px 20px;
    }

    .doctor-profile .profile-bottom-section
    .doctor-footer-logo {
        width: 120px;
    }

    .doctor-profile-modal .modal-body {
        padding: 24px;
    }

}

</style>
