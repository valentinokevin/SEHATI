
<style>

/* =========================================
   SEHATI - Input Pengukuran Manual
   Screen K05
   ========================================= */

.kader-manual .manual-content {
    padding: 36px 40px 20px;
}

/* =========================================
   HEADER HALAMAN
   ========================================= */

.kader-manual .manual-header {
    padding: 12px 10px 24px;
}

.kader-manual .manual-breadcrumb {
    color: var(--kader-primary);
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 14px;
}

.kader-manual .manual-header h1 {
    color: var(--kader-primary);
    font-family: Georgia, serif;
    font-size: clamp(26px, 3vw, 36px);
    font-weight: 600;
    line-height: 1.3;
    margin: 0 0 10px;
}

.kader-manual .manual-header p {
    color: var(--kader-muted);
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   IDENTITAS PETUGAS
   ========================================= */

.kader-manual .manual-officer-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 18px 22px;
    margin-bottom: 24px;
    border: 1px solid #dce9e6;
    border-radius: 22px;
    background: #f2f8f7;
}

.kader-manual .manual-officer-icon {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--kader-light);
    color: var(--kader-dark);
}

.kader-manual .manual-officer-info {
    flex: 1;
    min-width: 0;
}

.kader-manual .manual-officer-info span {
    display: block;
    color: var(--kader-muted);
    font-size: 11px;
    margin-bottom: 6px;
}

.kader-manual .manual-officer-info strong {
    display: block;
    color: var(--kader-dark);
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}

.kader-manual .manual-officer-info small {
    color: var(--kader-muted);
    font-size: 12px;
}

.kader-manual .manual-source-badge {
    padding: 8px 14px;
    background: var(--kader-dark);
    color: #ffffff;
    font-size: 11px;
    font-weight: 600;
    border-radius: 24px;
    white-space: nowrap;
}

/* =========================================
   FORM CARD
   ========================================= */

.kader-manual .manual-form-card {
    padding: 28px;
    margin-bottom: 26px;
    border-radius: 26px;
    background: var(--kader-light);
}

.kader-manual .manual-card-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
}

.kader-manual .manual-card-heading h2 {
    color: var(--kader-primary);
    font-size: 20px;
    font-weight: 600;
    margin: 0;
}

.kader-manual .manual-card-icon {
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
   FORM GRID
   ========================================= */

.kader-manual .manual-fieldset {
    min-width: 0;
    margin: 0;
    padding: 0;
    border: none;
}

.kader-manual .manual-form-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.kader-manual .manual-form-group {
    min-width: 0;
    padding: 18px;
    border-radius: 14px;
    background: rgba(255, 255, 255, .3);
}

.kader-manual .manual-wide {
    grid-column: 1 / -1;
}

.kader-manual .manual-form-group label {
    display: block;
    margin-bottom: 12px;
    color: var(--kader-muted);
    font-size: 11px;
    font-weight: 500;
}

.kader-manual .manual-required {
    color: var(--kader-danger);
}

/* =========================================
   INPUT STYLES
   ========================================= */

.kader-manual .manual-input {
    width: 100%;
    min-height: 46px;
    padding: 12px 14px;
    border: 1px solid #cee4e1;
    border-radius: 12px;
    background-color: rgba(255, 255, 255, .8);
    color: var(--kader-text);
    font-size: 14px;
    line-height: 1.6;
}

.kader-manual select.manual-input {
    padding-right: 36px;
}

.kader-manual .manual-input:focus {
    background-color: #ffffff;
    border-color: var(--kader-primary);
    box-shadow: 0 0 0 3px rgba(14, 118, 110, .12);
}

.kader-manual .manual-input::placeholder {
    color: #82918f;
}

.kader-manual textarea.manual-input {
    min-height: 90px;
    resize: vertical;
}

.kader-manual .manual-other-input {
    margin-top: 12px;
}

.kader-manual .manual-field-hint {
    display: block;
    margin-top: 9px;
    color: var(--kader-muted);
    font-size: 11px;
    line-height: 1.6;
}

.kader-manual .manual-character-count {
    color: var(--kader-muted);
    font-size: 11px;
    text-align: right;
    margin-top: 8px;
}

/* =========================================
   INPUT TEKANAN DARAH
   ========================================= */

.kader-manual .manual-pressure-inputs {
    display: grid;
    grid-template-columns:
        minmax(0, 1fr)
        auto
        minmax(0, 1fr);
    align-items: end;
    gap: 12px;
}

.kader-manual .manual-pressure-inputs > div {
    min-width: 0;
}

.kader-manual .manual-form-group
.manual-small-label {
    color: var(--kader-dark);
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 8px;
}

.kader-manual .manual-pressure-divider {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    color: var(--kader-dark);
    font-size: 24px;
    font-weight: 500;
}

.kader-manual .manual-unit-caption {
    display: block;
    text-align: right;
    margin-top: 8px;
    color: var(--kader-muted);
    font-size: 12px;
}

/* =========================================
   INPUT PARAMETER SATU NILAI
   ========================================= */

.kader-manual .manual-single-input {
    display: flex;
    align-items: stretch;
    gap: 10px;
}

.kader-manual .manual-single-input input {
    flex: 1;
    min-width: 0;
}

.kader-manual .manual-unit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 58px;
    padding: 10px 14px;
    border-radius: 12px;
    background: #cfe8e5;
    color: var(--kader-dark);
    font-size: 14px;
    font-weight: 600;
}

/* =========================================
   INFORMASI SUMBER DATA
   ========================================= */

.kader-manual .manual-information-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 24px;
    padding: 16px 18px;
    border: 1px solid #cfe6e2;
    border-radius: 14px;
    background: rgba(255, 255, 255, .7);
    color: var(--kader-primary);
}

.kader-manual .manual-information-note svg {
    flex-shrink: 0;
}

.kader-manual .manual-information-note p {
    color: var(--kader-muted);
    font-size: 13px;
    line-height: 1.8;
    margin: 0;
}

/* =========================================
   VALIDATION MESSAGE
   ========================================= */

.kader-manual .manual-validation-message {
    margin-top: 18px;
    padding: 15px 18px;
    background: #fce8e7;
    color: var(--kader-danger);
    border-radius: 14px;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.7;
}

.kader-manual .manual-validation-message.is-valid {
    background: #ffffff;
    color: var(--kader-primary);
    border: 1px solid #cfe6e2;
}

/* =========================================
   SUMMARY CARD
   ========================================= */

.kader-manual .manual-summary-card {
    padding: 26px 28px;
    margin-bottom: 26px;
    border-radius: 24px;
    border: 1px solid #dce9e6;
    background: #f2f8f7;
}

.kader-manual .manual-summary-card h2 {
    color: var(--kader-primary);
    font-size: 20px;
    font-weight: 600;
    margin-bottom: 10px;
}

.kader-manual .manual-summary-description {
    color: var(--kader-muted);
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 22px;
}

.kader-manual .manual-summary-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.kader-manual .manual-summary-item {
    min-width: 0;
    padding: 16px 18px;
    border-radius: 14px;
    background: var(--kader-light);
}

.kader-manual .manual-summary-item span {
    display: block;
    color: var(--kader-muted);
    font-size: 11px;
    margin-bottom: 10px;
}

.kader-manual .manual-summary-item strong {
    display: block;
    color: var(--kader-dark);
    font-size: 15px;
    font-weight: 600;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.kader-manual #summary-result {
    color: var(--kader-primary);
    font-size: 22px;
}

/* =========================================
   ACTION BUTTONS
   ========================================= */

.kader-manual .manual-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 14px;
    padding: 6px 0 14px;
}

.kader-manual .manual-actions .kader-btn {
    min-height: 52px;
    padding: 14px 24px;
    border-radius: 16px;
    font-size: 14px;
    font-weight: 600;
}

.kader-manual .manual-preview-btn {
    background: #ffffff;
    border: 1px solid var(--kader-primary);
    color: var(--kader-primary);
}

.kader-manual .manual-preview-btn:hover {
    background: var(--kader-light);
    color: var(--kader-dark);
}

.kader-manual .manual-actions
.kader-btn-light:hover {
    background: #cce8e5;
    color: var(--kader-dark);
}

.kader-manual .manual-actions
.kader-btn-primary:disabled {
    background: #8bb4b3;
    color: #ffffff;
    cursor: not-allowed;
}

.kader-manual .manual-action-note {
    color: var(--kader-muted);
    font-size: 12px;
    line-height: 1.7;
    text-align: center;
    margin: 6px 0 0;
}

/* =========================================
   FOOTER
   ========================================= */

.kader-manual .manual-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 767px) {

    .kader-manual .manual-content {
        padding: 24px 20px 16px;
    }

    .kader-manual .manual-form-card,
    .kader-manual .manual-summary-card {
        padding: 22px;
    }

    .kader-manual .manual-officer-card {
        flex-wrap: wrap;
    }

    .kader-manual .manual-source-badge {
        margin-left: 74px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .kader-manual .manual-content {
        padding: 20px 16px;
    }

    .kader-manual .manual-header {
        padding: 8px 4px 20px;
    }

    .kader-manual .manual-form-card,
    .kader-manual .manual-summary-card {
        padding: 18px;
        border-radius: 20px;
    }

    .kader-manual .manual-form-grid,
    .kader-manual .manual-summary-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .kader-manual .manual-form-group {
        padding: 14px;
    }

    .kader-manual .manual-pressure-inputs {
        gap: 8px;
    }

    .kader-manual .manual-actions {
        flex-direction: column;
    }

    .kader-manual .manual-actions .kader-btn {
        width: 100%;
    }

    .kader-manual .manual-officer-card {
        padding: 16px;
        gap: 12px;
    }

    .kader-manual .manual-officer-icon {
        width: 48px;
        height: 48px;
    }

    .kader-manual .manual-source-badge {
        margin-left: 60px;
    }

}

</style>
