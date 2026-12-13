
<style>

/* =========================================
   SEHATI - Peninjauan Dokter
   Screen: D06
   ========================================= */

.doctor-review {
    --review-primary: #087e80;
    --review-dark: #164e4a;
    --review-light: #e3f5f4;
    --review-bg: #f1fafa;
    --review-text: #173c39;
}

/* Main content */

.doctor-review .review-content {
    padding: 30px 36px 20px;
    background: #ffffff;
}

/* Page header */

.doctor-review .review-page-header {
    padding: 30px 36px;
    margin-bottom: 24px;
    background: var(--review-light);
    border-radius: 30px;
}

.doctor-review .review-breadcrumb {
    font-size: 12px;
    font-weight: 700;
    color: var(--review-primary);
    margin-bottom: 12px;
}

.doctor-review .review-page-header h1 {
    margin: 0 0 12px;
    font-family: Georgia, serif;
    font-size: clamp(25px, 3vw, 36px);
    font-weight: 700;
    color: var(--review-primary);
}

.doctor-review .review-page-header p {
    margin: 0;
    font-size: 14px;
    line-height: 1.6;
    color: #526561;
}

.doctor-review .review-integration-note {
    padding: 12px 16px;
    margin-bottom: 20px;
    border: 1px solid #dce9e6;
    border-radius: 12px;
    background: #f8fbfa;
    font-size: 12px;
    color: #526561;
}

/* Card */

.doctor-review .review-card {
    background: var(--review-bg);
    border-radius: 26px;
    padding: 28px;
    margin-bottom: 24px;
}

.doctor-review .review-card h2 {
    margin: 0 0 18px;
    font-size: 20px;
    font-weight: 700;
    color: var(--review-primary);
}

/* Patient information */

.doctor-review .review-patient-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 24px;
}

.doctor-review .review-info-box {
    display: flex;
    flex-direction: column;
    gap: 8px;
    background: var(--review-light);
    padding: 16px;
    border-radius: 14px;
}

.doctor-review .review-info-box span {
    font-size: 11px;
    color: #526561;
}

.doctor-review .review-info-box strong {
    font-size: 15px;
    font-weight: 600;
    color: var(--review-text);
}

/* Vital signs */

.doctor-review .review-vitals {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    padding: 10px 18px 14px;
}

.doctor-review .review-vital {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.doctor-review .review-vital span {
    font-size: 12px;
    color: #526561;
}

.doctor-review .review-vital strong {
    color: var(--review-primary);
    font-size: clamp(20px, 2vw, 28px);
    font-weight: 700;
}

.doctor-review .review-vital small {
    color: #526561;
    font-size: 11px;
}

/* Two columns */

.doctor-review .review-main-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    align-items: center;
}

.doctor-review .review-history-card p {
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 12px;
}

.doctor-review .review-history-card p:last-child {
    margin-bottom: 0;
}

.doctor-review .review-muted {
    color: #526561;
}

.doctor-review .review-allergy {
    color: #b8191e;
}

.doctor-review .review-companion {
    color: var(--review-primary);
    font-weight: 600;
}

/* Doctor notes */

.doctor-review .review-form-group {
    padding: 14px 16px;
    background: var(--review-light);
    border-radius: 14px;
    margin-bottom: 14px;
}

.doctor-review .review-form-group label {
    display: block;
    margin-bottom: 8px;
    color: #526561;
    font-size: 11px;
}

.doctor-review .review-input {
    resize: vertical;
    width: 100%;
    min-height: 72px;
    border: 1px solid transparent;
    border-radius: 8px;
    padding: 8px;
    background: rgba(255, 255, 255, .45);
    color: var(--review-text);
    font-size: 14px;
    line-height: 1.6;
}

.doctor-review .review-input:focus {
    background: #ffffff;
    border-color: var(--review-primary);
    box-shadow: 0 0 0 3px rgba(8, 126, 128, .12);
}

.doctor-review .review-input::placeholder {
    color: #647773;
}

.doctor-review .review-helper {
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 12px;
}

.doctor-review .review-draft-status {
    color: var(--review-primary);
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 0;
}

/* Action buttons */

.doctor-review .review-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 5px 0 20px;
}

.doctor-review .review-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 50px;
    padding: 14px 22px;
    border: none;
    border-radius: 14px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    text-align: center;
    transition: background-color .2s;
}

.doctor-review .review-btn-light {
    background: var(--review-light);
    color: var(--review-primary);
}

.doctor-review .review-btn-light:hover {
    background: #cce8e5;
    color: var(--review-dark);
}

.doctor-review .review-btn-primary {
    background: var(--review-primary);
    color: white;
}

.doctor-review .review-btn-primary:hover {
    background: var(--review-dark);
    color: white;
}

.doctor-review .review-btn:disabled {
    opacity: .65;
    cursor: not-allowed;
}

/* Logo bawah */

.doctor-review .review-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
    padding: 30px 36px 45px;
}

.doctor-review .review-bottom-section .doctor-bottom-brand {
    align-items: flex-start;
}

.doctor-review .review-bottom-section .doctor-footer-logo {
    display: block;
    width: 170px;
    height: auto;
    object-fit: contain;
}

/* Responsive */

@media (max-width: 991px) {

    .doctor-review .review-main-grid {
        grid-template-columns: 1fr;
    }

    .doctor-review .review-content {
        padding: 24px 20px;
    }

    .doctor-review .review-vitals {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 575px) {

    .doctor-review .review-content {
        padding: 20px 14px;
    }

    .doctor-review .review-page-header,
    .doctor-review .review-card {
        padding: 20px;
        border-radius: 20px;
    }

    .doctor-review .review-patient-grid {
        grid-template-columns: 1fr;
    }

    .doctor-review .review-vitals {
        padding: 10px 0;
    }

    .doctor-review .review-actions {
        flex-direction: column;
    }

    .doctor-review .review-btn {
        width: 100%;
    }

    .doctor-review .review-bottom-section {
        padding: 24px 20px;
    }

    .doctor-review .review-bottom-section .doctor-footer-logo {
        width: 120px;
    }

}

</style>
