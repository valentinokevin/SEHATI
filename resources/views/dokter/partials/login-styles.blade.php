
<style>

/* =========================================
   SEHATI - Login Dokter
   Screen D01
   ========================================= */

.doctor-login-page {
    --login-primary: #0e766e;
    --login-dark: #034b53;
    --login-light: #e3f5f4;
    --login-text: #173c39;
    --login-muted: #526561;
    --login-danger: #b8191e;

    position: relative;
    overflow: hidden;
    background: #ffffff;
    border-radius: 24px;
    color: var(--login-text);
    font-family: Arial, sans-serif;
}

.doctor-login-page [hidden] {
    display: none !important;
}

/* =========================================
   NAVBAR
   ========================================= */

.doctor-login-page .login-navbar {
    display: flex;
    align-items: center;
    min-height: 78px;
    padding: 10px 36px;
    background: var(--login-light);
    border-radius: 0 0 22px 22px;
    box-shadow: 0 3px 5px rgba(0, 0, 0, .08);
}

.doctor-login-page .login-navbar-logo {
    display: block;
    width: 72px;
    height: auto;
}

/* =========================================
   MAIN CONTENT
   ========================================= */

.doctor-login-page .login-content {
    position: relative;
    z-index: 1;
    padding: 54px 54px 20px;
}

.doctor-login-page .login-card {
    position: relative;
    max-width: 1020px;
    margin: 0 auto;
    padding: 48px;
    border: 1px solid #f0f5f4;
    border-radius: 28px;

    background: radial-gradient(
        ellipse at top right,
        #e5faf8 0%,
        #ffffff 50%
    );

    box-shadow: 0 12px 28px rgba(0, 0, 0, .09);
}

/* =========================================
   HEADER
   ========================================= */

.doctor-login-page .login-header {
    margin-bottom: 32px;
}

.doctor-login-page .login-header h1 {
    color: var(--login-dark);
    font-family: Georgia, serif;
    font-size: clamp(28px, 3.5vw, 40px);
    font-weight: 600;
    line-height: 1.35;
    margin: 0 0 22px;
}

.doctor-login-page .login-header p {
    max-width: 550px;
    margin: 0;
    color: var(--login-muted);
    font-size: 15px;
    line-height: 1.8;
}

/* =========================================
   MAIN GRID
   ========================================= */

.doctor-login-page .login-main-grid {
    display: grid;
    grid-template-columns:
        minmax(0, 1fr)
        minmax(0, 1fr);
    align-items: center;
    gap: 42px;
}

.doctor-login-page .login-form {
    min-width: 0;
    margin: 0;
}

/* =========================================
   FORM CARD
   ========================================= */

.doctor-login-page .login-form-card {
    padding: 26px;
    border-radius: 22px;
    background: var(--login-light);
    box-shadow: 0 4px 6px rgba(0, 0, 0, .08);
}

.doctor-login-page .login-form-card h2 {
    color: var(--login-dark);
    font-size: 21px;
    font-weight: 600;
    margin: 0 0 10px;
}

.doctor-login-page .login-form-description {
    margin: 0 0 26px;
    color: var(--login-muted);
    font-size: 13px;
    line-height: 1.7;
}

/* =========================================
   FORM GROUP
   ========================================= */

.doctor-login-page .login-form-group {
    margin-bottom: 24px;
}

.doctor-login-page .login-form-group label {
    display: block;
    margin-bottom: 10px;
    color: var(--login-text);
    font-size: 13px;
    font-weight: 600;
}

/* =========================================
   INPUT
   ========================================= */

.doctor-login-page .login-input-wrapper {
    display: flex;
    align-items: center;
    min-height: 52px;
    padding: 0 14px;
    gap: 10px;
    border: 1px solid transparent;
    border-radius: 28px;
    background: #ffffff;
    box-shadow: 0 3px 4px rgba(0, 0, 0, .07);
    transition:
        border-color .2s,
        box-shadow .2s;
}

.doctor-login-page .login-input-wrapper:focus-within {
    border-color: var(--login-primary);
    box-shadow: 0 0 0 3px rgba(14, 118, 110, .12);
}

.doctor-login-page .login-input-icon {
    flex-shrink: 0;
    color: var(--login-dark);
}

.doctor-login-page .login-input-wrapper input {
    display: block;
    flex: 1;
    min-width: 0;
    width: 100%;
    min-height: 50px;
    padding: 10px 0;
    border: none;
    outline: none;
    background: transparent;
    color: var(--login-text);
    font-size: 14px;
}

.doctor-login-page .login-input-wrapper input::placeholder {
    color: #82918f;
    font-size: 13px;
}

.doctor-login-page .login-input-wrapper.is-invalid {
    border-color: var(--login-danger);
}

/* =========================================
   SHOW / HIDE PASSWORD
   ========================================= */

.doctor-login-page .login-password-toggle {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    padding: 0;
    background: transparent;
    border: none;
    border-radius: 50%;
    color: var(--login-primary);
    cursor: pointer;
}

.doctor-login-page .login-password-toggle:hover {
    background: var(--login-light);
}

/* Mencegah ikon password bawaan Edge
   tampil bersamaan dengan ikon custom. */

.doctor-login-page input::-ms-reveal,
.doctor-login-page input::-ms-clear {
    display: none;
}

/* =========================================
   SUBMIT BUTTON
   ========================================= */

.doctor-login-page .login-submit-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: 100%;
    min-height: 54px;
    padding: 14px 18px;
    margin-top: 8px;
    border: none;
    border-radius: 30px;
    background: var(--login-dark);
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 4px 7px rgba(3, 75, 83, .15);
    transition:
        background-color .2s,
        transform .1s;
}

.doctor-login-page .login-submit-btn:hover {
    background: var(--login-primary);
}

.doctor-login-page .login-submit-btn:active {
    transform: scale(.98);
}

.doctor-login-page .login-submit-btn:disabled {
    background: #83afac;
    cursor: wait;
}

.doctor-login-page .login-submit-btn svg {
    flex-shrink: 0;
}

.doctor-login-page .login-password-toggle:focus-visible,
.doctor-login-page .login-submit-btn:focus-visible {
    outline: 3px solid var(--login-primary);
    outline-offset: 4px;
}

.doctor-login-page .login-security-note {
    color: var(--login-muted);
    font-size: 11px;
    line-height: 1.7;
    text-align: center;
    margin: 18px 0 0;
}

/* =========================================
   ERROR MESSAGE
   ========================================= */

.doctor-login-page .login-error-message {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 14px;
    margin-bottom: 22px;
    border: 1px solid #f2caca;
    border-radius: 14px;
    background: #fce8e7;
    color: var(--login-danger);
}

.doctor-login-page .login-error-message svg {
    flex-shrink: 0;
}

.doctor-login-page .login-error-message p {
    margin: 0 0 6px;
    font-size: 12px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.doctor-login-page .login-error-message p:last-child {
    margin-bottom: 0;
}

/* =========================================
   PORTAL INFORMATION
   ========================================= */

.doctor-login-page .login-portal-information {
    min-width: 0;
    padding: 12px 0;
}

.doctor-login-page .login-portal-icon {
    display: grid;
    place-items: center;
    width: 80px;
    height: 80px;
    margin-bottom: 20px;
    border-radius: 24px;
    background: #d6eeeb;
    color: var(--login-dark);
}

.doctor-login-page .login-portal-information h2 {
    color: var(--login-dark);
    font-family: Georgia, serif;
    font-size: 25px;
    line-height: 1.4;
    margin: 0 0 12px;
}

.doctor-login-page .login-portal-information > p {
    margin: 0 0 24px;
    color: var(--login-muted);
    font-size: 14px;
    line-height: 1.8;
}

/* =========================================
   FEATURE LIST
   ========================================= */

.doctor-login-page .login-feature-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.doctor-login-page .login-feature-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    border-radius: 18px;
    background: var(--login-light);
}

.doctor-login-page .login-feature-icon {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #ffffff;
    color: var(--login-primary);
}

.doctor-login-page .login-feature-item strong {
    display: block;
    color: var(--login-dark);
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

.doctor-login-page .login-feature-item small {
    display: block;
    color: var(--login-muted);
    font-size: 11px;
    line-height: 1.6;
}

.doctor-login-page .login-portal-note {
    margin-top: 20px;
    color: var(--login-muted);
    font-size: 12px;
    line-height: 1.7;
}

/* =========================================
   BOTTOM LOGO & DECORATION
   ========================================= */

.doctor-login-page .login-bottom-section {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: flex-start;
    min-height: 190px;
    padding: 28px 46px 22px;
}

.doctor-login-page .login-bottom-section::before {
    content: "";
    position: absolute;
    left: -90px;
    bottom: 0;
    width: 420px;
    height: 210px;
    background: #e3f5f4;
    border-radius: 45% 65% 50% 35%;
    transform: rotate(-12deg);
    pointer-events: none;
}

.doctor-login-page .login-footer-logo {
    position: relative;
    z-index: 1;
    display: block;
    width: 170px;
    height: auto;
}

/* =========================================
   FOOTER
   ========================================= */

.doctor-login-page .login-footer {
    position: relative;
    z-index: 1;
    padding: 12px 24px 26px;
    text-align: center;
    color: var(--login-muted);
    font-size: 12px;
    line-height: 1.7;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 991px) {

    .doctor-login-page .login-content {
        padding: 36px 28px 20px;
    }

    .doctor-login-page .login-card {
        padding: 32px;
    }

    .doctor-login-page .login-main-grid {
        gap: 24px;
    }

    .doctor-login-page .login-form-card {
        padding: 20px;
    }

}

@media (max-width: 767px) {

    .doctor-login-page .login-main-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .doctor-login-page .login-navbar {
        padding: 10px 20px;
    }

    .doctor-login-page .login-navbar-logo {
        width: 60px;
    }

    .doctor-login-page .login-content {
        padding: 24px 18px 12px;
    }

    .doctor-login-page .login-card {
        padding: 24px;
    }

    .doctor-login-page .login-bottom-section {
        min-height: 140px;
        padding: 24px;
    }

    .doctor-login-page .login-footer-logo {
        width: 120px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .doctor-login-page .login-card {
        padding: 20px 16px;
        border-radius: 20px;
    }

    .doctor-login-page .login-header h1 {
        font-size: 28px;
        margin-bottom: 14px;
    }

    .doctor-login-page .login-header p {
        font-size: 13px;
    }

    .doctor-login-page .login-form-card {
        padding: 18px;
        border-radius: 18px;
    }

    .doctor-login-page .login-input-wrapper {
        padding: 0 12px;
        gap: 8px;
    }

    .doctor-login-page .login-submit-btn {
        font-size: 13px;
    }

    .doctor-login-page .login-portal-icon {
        width: 64px;
        height: 64px;
    }

    .doctor-login-page .login-portal-information h2 {
        font-size: 23px;
    }

    .doctor-login-page .login-bottom-section::before {
        width: 300px;
        height: 150px;
    }

}
/* Menyamakan warna input saat autofill */

.doctor-login-page .login-input-wrapper input {
    background-color: #ffffff;
}

.doctor-login-page .login-input-wrapper input:-webkit-autofill,
.doctor-login-page .login-input-wrapper input:-webkit-autofill:hover,
.doctor-login-page .login-input-wrapper input:-webkit-autofill:focus,
.doctor-login-page .login-input-wrapper input:-webkit-autofill:active {
    -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
    -webkit-text-fill-color: #173c39 !important;
    caret-color: #173c39;
    background-color: #ffffff !important;
}
</style>
