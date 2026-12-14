
<style>

/* =========================================
   SEHATI - Tutup Sesi Kader
   Screen K04
   ========================================= */

.kader-close .close-content {
    padding: 36px 40px 20px;
}

/* =========================================
   HEADER HALAMAN
   ========================================= */

.kader-close .close-header {
    padding: 12px 10px 24px;
}

.kader-close .close-breadcrumb {
    color: var(--kader-primary);
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 14px;
}

.kader-close .close-header h1 {
    color: var(--kader-primary);
    font-family: Georgia, serif;
    font-size: clamp(26px, 3vw, 36px);
    font-weight: 600;
    line-height: 1.3;
    margin: 0 0 10px;
}

.kader-close .close-header p {
    color: var(--kader-muted);
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   INFORMATION CARD
   ========================================= */

.kader-close .close-information-card {
    padding: 28px;
    border-radius: 26px;
    background: var(--kader-light);
    margin-bottom: 24px;
}

.kader-close .close-card-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
}

.kader-close .close-card-heading h2 {
    color: var(--kader-primary);
    font-size: 20px;
    font-weight: 600;
    margin: 0;
}

.kader-close .close-card-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #ffffff;
    color: var(--kader-primary);
}

/* =========================================
   INFORMATION GRID
   ========================================= */

.kader-close .close-information-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px 22px;
    margin-bottom: 24px;
}

.kader-close .close-info-box {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 10px;
    min-width: 0;
    min-height: 80px;
    padding: 16px 18px;
    border-radius: 14px;
    background: rgba(255, 255, 255, .3);
}

.kader-close .close-info-box span {
    color: var(--kader-muted);
    font-size: 11px;
    font-weight: 500;
}

.kader-close .close-info-box strong {
    color: var(--kader-text);
    font-size: 15px;
    font-weight: 600;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.kader-close .close-description {
    color: var(--kader-muted);
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 18px;
}

/* =========================================
   WARNING
   ========================================= */

.kader-close .close-warning {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px 18px;
    background: #fce8e7;
    color: var(--kader-danger);
    border-radius: 14px;
}

.kader-close .close-warning svg {
    flex-shrink: 0;
}

.kader-close .close-warning p {
    font-size: 13px;
    font-weight: 500;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   CHECKLIST CARD
   ========================================= */

.kader-close .close-checklist-card {
    padding: 26px 28px;
    margin-bottom: 28px;
    border: 1px solid #dce9e6;
    border-radius: 24px;
    background: #f2f8f7;
}

.kader-close .close-checklist-card h2 {
    color: var(--kader-primary);
    font-size: 20px;
    font-weight: 600;
    margin-bottom: 10px;
}

.kader-close .close-checklist-description {
    color: var(--kader-muted);
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 22px;
}

.kader-close .close-checklist {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.kader-close .close-checklist-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    border: 1px solid #e1eeeb;
    border-radius: 16px;
    background: #ffffff;
}

.kader-close .close-checklist-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--kader-light);
    color: var(--kader-primary);
}

.kader-close .close-checklist-info {
    flex: 1;
    min-width: 0;
}

.kader-close .close-checklist-info strong {
    display: block;
    color: var(--kader-dark);
    font-size: 14px;
    font-weight: 600;
    line-height: 1.6;
    margin-bottom: 4px;
}

.kader-close .close-checklist-info small {
    display: block;
    color: var(--kader-muted);
    font-size: 12px;
    line-height: 1.6;
}

.kader-close .close-checklist-status {
    display: inline-flex;
    flex-shrink: 0;
    padding: 6px 12px;
    background: #e8efee;
    color: #647773;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

/* =========================================
   ACTION BUTTONS
   ========================================= */

.kader-close .close-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 16px;
    padding: 6px 0 14px;
}

.kader-close .close-actions .kader-btn {
    min-height: 52px;
    padding: 14px 28px;
    border-radius: 16px;
    font-size: 14px;
    font-weight: 600;
}

.kader-close .close-actions
.kader-btn-light:hover {
    background: #cce8e5;
    color: var(--kader-dark);
}

/* Tombol merah sesuai Figma */

.kader-close .close-submit-btn {
    background: #b8191e;
    color: #ffffff;
}

.kader-close .close-submit-btn:hover:not(:disabled) {
    background: #991b1b;
    color: #ffffff;
}

.kader-close .close-submit-btn:disabled {
    background: #dba1a1;
    color: #ffffff;
    cursor: not-allowed;
}

.kader-close .close-action-note {
    color: var(--kader-muted);
    font-size: 12px;
    line-height: 1.7;
    text-align: center;
    margin: 6px 0 0;
}

/* =========================================
   FOOTER
   ========================================= */

.kader-close .close-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 767px) {

    .kader-close .close-content {
        padding: 24px 20px 16px;
    }

    .kader-close .close-information-card,
    .kader-close .close-checklist-card {
        padding: 22px;
    }

    .kader-close .close-checklist-item {
        flex-wrap: wrap;
    }

    .kader-close .close-checklist-status {
        margin-left: 56px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .kader-close .close-content {
        padding: 20px 16px;
    }

    .kader-close .close-header {
        padding: 8px 4px 20px;
    }

    .kader-close .close-information-card,
    .kader-close .close-checklist-card {
        padding: 18px;
        border-radius: 20px;
    }

    .kader-close .close-information-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .kader-close .close-info-box {
        padding: 14px 16px;
        min-height: 68px;
    }

    .kader-close .close-checklist-item {
        padding: 14px;
        gap: 12px;
    }

    .kader-close .close-checklist-status {
        margin-left: 54px;
    }

    .kader-close .close-actions {
        flex-direction: column;
    }

    .kader-close .close-actions .kader-btn {
        width: 100%;
    }

}

</style>
