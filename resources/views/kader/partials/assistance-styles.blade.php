
<style>

/* =========================================
   SEHATI - Bantuan Kader Posyandu
   Screen K03
   ========================================= */

.kader-assistance .assistance-content {
    padding: 36px 40px 20px;
}

/* =========================================
   HEADER
   ========================================= */

.kader-assistance .assistance-header {
    padding: 12px 10px 24px;
}

.kader-assistance .assistance-breadcrumb {
    color: var(--kader-primary);
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 14px;
}

.kader-assistance .assistance-header h1 {
    color: var(--kader-primary);
    font-family: Georgia, serif;
    font-size: clamp(26px, 3vw, 36px);
    font-weight: 600;
    line-height: 1.3;
    margin: 0 0 10px;
}

.kader-assistance .assistance-header p {
    color: var(--kader-muted);
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   ASSISTANCE CARD
   ========================================= */

.kader-assistance .assistance-card {
    padding: 28px;
    border-radius: 26px;
    background: var(--kader-light);
    margin-bottom: 26px;
}

.kader-assistance .assistance-card-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.kader-assistance .assistance-card-heading h2 {
    font-size: 20px;
    font-weight: 600;
    color: var(--kader-primary);
    margin: 0;
}

.kader-assistance .assistance-card-icon {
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
   IDENTITAS KADER
   ========================================= */

.kader-assistance .assistance-officer {
    color: var(--kader-text);
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 24px;
    overflow-wrap: anywhere;
}

.kader-assistance .assistance-officer strong {
    font-weight: 600;
}

.kader-assistance .assistance-separator {
    margin: 0 4px;
    color: var(--kader-primary);
}

/* =========================================
   FORMULIR
   ========================================= */

.kader-assistance .assistance-fieldset {
    padding: 0;
    margin: 0;
    border: none;
    min-width: 0;
}

.kader-assistance .assistance-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 16px;
}

.kader-assistance .assistance-form-group {
    min-width: 0;
    padding: 16px;
    border-radius: 14px;
    background: rgba(255, 255, 255, .3);
}

.kader-assistance .assistance-form-group label {
    display: block;
    font-size: 11px;
    font-weight: 500;
    color: var(--kader-muted);
    margin-bottom: 10px;
}

.kader-assistance .assistance-input {
    width: 100%;
    min-height: 46px;
    padding: 12px 14px;
    border: 1px solid #cee4e1;
    border-radius: 12px;
    background-color: rgba(255, 255, 255, .75);
    color: var(--kader-text);
    font-size: 14px;
    line-height: 1.6;
}

.kader-assistance select.assistance-input {
    padding-right: 36px;
}

.kader-assistance .assistance-input:focus {
    background-color: #ffffff;
    border-color: var(--kader-primary);
    box-shadow: 0 0 0 3px rgba(14, 118, 110, .12);
}

.kader-assistance .assistance-input::placeholder {
    color: #647773;
}

.kader-assistance .assistance-notes-group {
    margin-bottom: 20px;
}

.kader-assistance textarea.assistance-input {
    min-height: 90px;
    resize: vertical;
}

.kader-assistance .assistance-character-count {
    text-align: right;
    color: var(--kader-muted);
    font-size: 11px;
    margin-top: 8px;
}

/* =========================================
   PETUNJUK PENDAMPINGAN
   ========================================= */

.kader-assistance .assistance-instructions p {
    font-size: 14px;
    color: var(--kader-muted);
    line-height: 1.8;
    margin: 0 0 16px;
}

.kader-assistance .assistance-instructions strong {
    font-weight: 600;
}

/* =========================================
   PETUNJUK DINAMIS
   ========================================= */

.kader-assistance .assistance-context-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px;
    margin-bottom: 18px;
    border: 1px solid #cfe6e2;
    border-radius: 14px;
    background: #ffffff;
    color: var(--kader-primary);
}

.kader-assistance .assistance-context-note svg {
    flex-shrink: 0;
}

.kader-assistance .assistance-context-note p {
    color: var(--kader-text);
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   PERINGATAN DARURAT
   ========================================= */

.kader-assistance .assistance-emergency-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 14px 16px;
    border-radius: 12px;
    background: #fce8e7;
    color: var(--kader-danger);
}

.kader-assistance .assistance-emergency-note svg {
    flex-shrink: 0;
}

.kader-assistance .assistance-emergency-note p {
    font-size: 13px;
    font-weight: 500;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   TOMBOL NAVIGASI
   ========================================= */

.kader-assistance .assistance-actions {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    padding: 5px 0 12px;
}

.kader-assistance .assistance-actions .kader-btn {
    min-height: 52px;
    padding: 14px 22px;
    border-radius: 16px;
    font-size: 14px;
    font-weight: 600;
}

.kader-assistance .assistance-actions
.kader-btn-primary {
    background: #087e80;
    color: #ffffff;
}

.kader-assistance .assistance-actions
.kader-btn-primary:hover {
    background: #034b53;
}

.kader-assistance .assistance-actions
.kader-btn-light:hover:not(:disabled) {
    background: #cce8e5;
    color: var(--kader-dark);
}

.kader-assistance .assistance-actions
.kader-btn:disabled {
    background: #e8efee;
    color: #728783;
    cursor: not-allowed;
}

.kader-assistance .assistance-action-note {
    color: var(--kader-muted);
    font-size: 12px;
    line-height: 1.7;
    text-align: center;
    margin: 8px 0 0;
}

/* =========================================
   FOOTER
   ========================================= */

.kader-assistance .assistance-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 767px) {

    .kader-assistance .assistance-content {
        padding: 24px 20px 16px;
    }

    .kader-assistance .assistance-card {
        padding: 22px;
    }

    .kader-assistance .assistance-actions {
        gap: 12px;
    }

    .kader-assistance .assistance-actions
    .kader-btn {
        font-size: 13px;
        padding: 12px 16px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .kader-assistance .assistance-content {
        padding: 20px 16px;
    }

    .kader-assistance .assistance-header {
        padding: 8px 4px 20px;
    }

    .kader-assistance .assistance-card {
        padding: 18px;
        border-radius: 20px;
    }

    .kader-assistance .assistance-form-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .kader-assistance .assistance-form-group {
        padding: 12px;
    }

    .kader-assistance .assistance-actions {
        flex-direction: column;
    }

    .kader-assistance .assistance-actions
    .kader-btn {
        width: 100%;
    }

    .kader-assistance .assistance-card-heading h2 {
        font-size: 18px;
    }

    .kader-assistance .assistance-officer {
        font-size: 13px;
    }

}

</style>
