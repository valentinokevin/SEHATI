
<style>

/* =========================================
   SEHATI - Kader Base Styles
   ========================================= */

.kader-page {
    --kader-primary: #0e766e;
    --kader-dark: #034b53;
    --kader-light: #e3f5f4;
    --kader-bg: #f2f8f7;
    --kader-text: #173c39;
    --kader-muted: #526561;
    --kader-danger: #b8191e;

    background: #ffffff;
    color: var(--kader-text);
    font-family: Arial, sans-serif;
    border-radius: 24px;
    overflow: hidden;
}

.kader-page [hidden] {
    display: none !important;
}

.kader-page button,
.kader-page a,
.kader-page input {
    -webkit-tap-highlight-color: transparent;
}

.kader-page button:focus-visible,
.kader-page a:focus-visible {
    outline: 3px solid #0e766e;
    outline-offset: 4px;
}

/* =========================================
   NAVBAR
   ========================================= */

.kader-page .kader-navbar {
    display: flex;
    align-items: center;
    min-height: 76px;
    padding: 8px 36px;
    background: var(--kader-light);
    border-radius: 0 0 20px 20px;
}

.kader-page .kader-navbar-brand {
    display: flex;
    align-items: center;
}

.kader-page .kader-navbar-logo {
    display: block;
    width: 72px;
    height: auto;
}

/* =========================================
   CONTENT
   ========================================= */

.kader-page .kader-content {
    padding: 32px 30px 20px;
}

.kader-page .kader-section-title {
    color: var(--kader-dark);
    font-family: Georgia, serif;
    font-size: clamp(21px, 2.5vw, 26px);
    font-weight: 600;
    line-height: 1.4;
    margin: 0;
}

.kader-page .kader-section-description {
    color: var(--kader-muted);
    font-size: 12px;
    line-height: 1.6;
    margin: 5px 0 0;
}

/* =========================================
   REUSABLE CARD
   ========================================= */

.kader-page .kader-card {
    min-width: 0;
    background: #ffffff;
    border: 1px solid #edf2f1;
    border-radius: 30px;
    padding: 26px;
    box-shadow: 0 3px 5px rgba(0, 0, 0, .07);
}

.kader-page .kader-card-header {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 26px;
}

.kader-page .kader-card-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--kader-primary);
    color: #ffffff;
}

/* =========================================
   BUTTON
   ========================================= */

.kader-page .kader-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 48px;
    padding: 12px 24px;
    border: none;
    border-radius: 28px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: background-color .2s;
}

.kader-page .kader-btn-primary {
    background: var(--kader-dark);
    color: #ffffff;
}

.kader-page .kader-btn-primary:hover {
    background: var(--kader-primary);
    color: #ffffff;
}

.kader-page .kader-btn-light {
    background: var(--kader-light);
    color: var(--kader-dark);
}

.kader-page .kader-btn:disabled {
    background: #8bb4b3;
    color: #ffffff;
    cursor: not-allowed;
}

/* =========================================
   INFORMATION NOTE
   ========================================= */

.kader-page .kader-integration-note {
    padding: 14px 18px;
    margin-bottom: 24px;
    border: 1px solid #dce9e6;
    border-radius: 14px;
    background: #f8fbfa;
    color: var(--kader-muted);
    font-size: 12px;
    line-height: 1.7;
}

/* =========================================
   FOOTER
   ========================================= */

.kader-page .kader-bottom-section {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 28px 36px 40px;
}

.kader-page .kader-footer-logo {
    display: block;
    width: 170px;
    height: auto;
}

.kader-page .kader-footer-text {
    padding: 0 24px 20px;
    color: var(--kader-muted);
    font-size: 12px;
    text-align: center;
    line-height: 1.7;
}

/* =========================================
   RESPONSIVE
   ========================================= */

@media (max-width: 767px) {

    .kader-page .kader-navbar {
        padding: 10px 20px;
    }

    .kader-page .kader-navbar-logo {
        width: 60px;
    }

    .kader-page .kader-content {
        padding: 20px 16px;
    }

    .kader-page .kader-card {
        padding: 20px;
        border-radius: 22px;
    }

    .kader-page .kader-bottom-section {
        flex-direction: column-reverse;
        align-items: flex-start;
        padding: 24px 20px;
    }

    .kader-page .kader-footer-logo {
        width: 120px;
    }

}

</style>
