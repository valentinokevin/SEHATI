
<style>

/* =========================================
   SEHATI - Aktivasi Kios
   Screen K01
   ========================================= */

/* =========================================
   BANNER
   ========================================= */

.kader-activation .activation-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 30px;
    margin-bottom: 24px;
    border-radius: 24px;
    background: linear-gradient(
        110deg,
        #e3f5f4,
        #e2f5f9
    );
}

.kader-activation .activation-banner-main {
    display: flex;
    align-items: center;
    gap: 20px;
    flex: 1;
    min-width: 0;
}

.kader-activation .activation-banner-icon {
    display: grid;
    place-items: center;
    width: 64px;
    height: 64px;
    flex-shrink: 0;
    border-radius: 18px;
    background: #6b9186;
    color: #ffffff;
}

.kader-activation .activation-banner-text h1 {
    color: var(--kader-dark);
    font-family: Georgia, serif;
    font-size: clamp(24px, 2.6vw, 32px);
    font-weight: 500;
    line-height: 1.35;
    margin: 18px 0 8px;
}

.kader-activation .activation-banner-text p {
    max-width: 650px;
    color: var(--kader-muted);
    font-size: 14px;
    line-height: 1.8;
    margin: 0;
}

.kader-activation .activation-kiosk-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 24px;
    background: #ffffff;
    color: var(--kader-primary);
    font-size: 11px;
    font-weight: 600;
}

.kader-activation .activation-status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #8b9f9a;
}

.kader-activation .activation-banner-side {
    display: flex;
    align-items: center;
    gap: 14px;
}

.kader-activation .activation-date {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 16px;
    background: #ffffff;
}

.kader-activation .activation-date-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 38px;
    height: 38px;
    border-radius: 12px;
    background: var(--kader-light);
    color: var(--kader-dark);
}

.kader-activation .activation-date span {
    display: block;
    color: var(--kader-muted);
    font-size: 10px;
    margin-bottom: 5px;
}

.kader-activation .activation-date strong {
    display: block;
    color: var(--kader-text);
    font-size: 13px;
    line-height: 1.5;
}

.kader-activation .activation-banner-logo {
    width: 110px;
    height: auto;
}

/* =========================================
   MAIN GRID
   ========================================= */

.kader-activation .activation-main-grid {
    display: grid;
    grid-template-columns:
        minmax(0, 1.15fr)
        minmax(0, .85fr);
    gap: 26px;
    align-items: start;
}

/* =========================================
   IDENTITAS KADER
   ========================================= */

.kader-activation .activation-profile {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px;
    margin-bottom: 28px;
    background: var(--kader-light);
    border-radius: 28px;
}

.kader-activation .activation-avatar {
    display: grid;
    place-items: center;
    width: 68px;
    height: 68px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #ffffff;
    color: var(--kader-dark);
}

.kader-activation .activation-profile-info {
    flex: 1;
    min-width: 0;
}

.kader-activation .activation-profile-info strong {
    display: block;
    color: var(--kader-dark);
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 6px;
    overflow-wrap: anywhere;
}

.kader-activation .activation-profile-info span {
    display: block;
    color: var(--kader-muted);
    font-size: 12px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.kader-activation .activation-profile-info
.activation-shift {
    display: inline-block;
    margin-top: 5px;
    padding: 3px 8px;
    border-radius: 12px;
    background: #d5ecea;
    color: var(--kader-dark);
    font-size: 10px;
    font-weight: 600;
}

.kader-activation .activation-switch-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 44px;
    padding: 8px 12px;
    border: none;
    border-radius: 24px;
    background: #ffffff;
    color: var(--kader-dark);
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.kader-activation .activation-switch-btn:hover {
    background: #cfe7e4;
}

/* =========================================
   PIN HEADER
   ========================================= */

.kader-activation .activation-pin-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 10px;
}

.kader-activation .activation-pin-header label {
    color: var(--kader-dark);
    font-size: 14px;
    font-weight: 600;
}

.kader-activation .activation-pin-header span {
    color: var(--kader-primary);
    font-size: 11px;
    font-weight: 600;
}

.kader-activation .activation-pin-note {
    color: var(--kader-muted);
    font-size: 11px;
    line-height: 1.7;
    margin-bottom: 14px;
}

/* =========================================
   PIN DOTS
   ========================================= */

.kader-activation .activation-pin-display {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    min-height: 44px;
    padding: 10px 16px;
    margin-bottom: 24px;
    border-radius: 30px;
    background: #def0ee;
}

.kader-activation .activation-pin-dot {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #cbe3e1;
    transition: background-color .15s;
}

.kader-activation .activation-pin-dot.is-filled {
    background: var(--kader-dark);
}

/* =========================================
   NUMERIC KEYPAD
   ========================================= */

.kader-activation .activation-keypad-fieldset {
    border: none;
    margin: 0;
    padding: 0;
    min-width: 0;
}

.kader-activation .activation-keypad {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    width: 100%;
    max-width: 380px;
    margin: 0 auto;
}

.kader-activation .activation-key {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 62px;
    padding: 10px;
    border: none;
    border-radius: 35px;
    background: var(--kader-light);
    color: var(--kader-dark);
    font-family: Arial, sans-serif;
    font-size: 28px;
    font-weight: 700;
    cursor: pointer;
    transition:
        background-color .15s,
        transform .1s;
}

.kader-activation .activation-key:hover {
    background: #cde8e5;
}

.kader-activation .activation-key:active {
    background: #b5d8d4;
    transform: scale(.96);
}

.kader-activation .activation-key-action {
    background: #def0ee;
    font-size: 13px;
    font-weight: 500;
}

.kader-activation .activation-key:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.kader-activation .activation-pin-feedback {
    margin: 20px 0 0;
    text-align: center;
    color: var(--kader-muted);
    font-size: 12px;
    line-height: 1.7;
}

.kader-activation .activation-pin-feedback.is-complete {
    color: var(--kader-primary);
    font-weight: 600;
}

/* =========================================
   DIAGNOSTIC HEADER
   ========================================= */

.kader-activation .activation-diagnostic-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 24px;
}

.kader-activation .activation-diagnostic-header h2 {
    display: flex;
    align-items: center;
    gap: 8px;
}

.kader-activation .activation-diagnostic-header h2 svg {
    flex-shrink: 0;
    color: var(--kader-primary);
}

.kader-activation .activation-diagnostic-count {
    display: inline-flex;
    padding: 6px 12px;
    border-radius: 20px;
    background: var(--kader-dark);
    color: #ffffff;
    font-size: 10px;
    font-weight: 600;
    white-space: nowrap;
}

/* =========================================
   DEVICE LIST
   ========================================= */

.kader-activation .activation-device-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.kader-activation .activation-device {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 68px;
    padding: 12px;
    border-radius: 28px;
    background: var(--kader-light);
}

.kader-activation .activation-device-icon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #ffffff;
    color: var(--kader-dark);
}

.kader-activation .activation-device-info {
    min-width: 0;
    flex: 1;
}

.kader-activation .activation-device-info strong {
    display: block;
    color: var(--kader-dark);
    font-size: 13px;
    line-height: 1.5;
    font-weight: 600;
}

.kader-activation .activation-device-info span {
    display: block;
    margin-top: 3px;
    color: var(--kader-muted);
    font-size: 10px;
    line-height: 1.5;
}

.kader-activation .activation-device-status {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 5px;
    flex-shrink: 0;
}

.kader-activation .activation-device-badge {
    padding: 4px 9px;
    border-radius: 16px;
    background: #d3e5e2;
    color: #526561;
    font-size: 10px;
    font-weight: 600;
}

.kader-activation .activation-device-status small {
    color: var(--kader-muted);
    font-size: 9px;
}

/* =========================================
   NETWORK CARD
   ========================================= */

.kader-activation .activation-network-card {
    padding: 18px 16px;
    margin-top: 24px;
    border-radius: 26px;
    background: #def0ee;
}

.kader-activation .activation-network-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

.kader-activation .activation-network-header div {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--kader-dark);
    font-size: 13px;
    font-weight: 600;
}

.kader-activation .activation-network-header span {
    font-size: 10px;
    color: var(--kader-muted);
}

.kader-activation .activation-network-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 16px;
}

.kader-activation .activation-network-body strong {
    font-family: Georgia, serif;
    color: var(--kader-dark);
    font-size: 22px;
    font-weight: 500;
}

.kader-activation .activation-network-body span {
    color: var(--kader-muted);
    font-size: 11px;
}

.kader-activation .activation-diagnostic-note {
    color: var(--kader-muted);
    font-size: 11px;
    line-height: 1.8;
    margin: 20px 0 0;
}

/* =========================================
   ACTIVATION BUTTON
   ========================================= */

.kader-activation .activation-submit-group {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 10px;
}

.kader-activation .activation-submit-btn {
    min-height: 54px;
    padding: 14px 24px;
}

.kader-activation .activation-submit-btn svg {
    flex-shrink: 0;
}

.kader-activation .activation-submit-group small {
    color: var(--kader-muted);
    font-size: 11px;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 1100px) {

    .kader-activation .activation-banner {
        flex-direction: column;
        align-items: flex-start;
    }

    .kader-activation .activation-banner-side {
        width: 100%;
        justify-content: space-between;
    }

    .kader-activation .activation-banner-logo {
        width: 90px;
    }

}

@media (max-width: 991px) {

    .kader-activation .activation-main-grid {
        grid-template-columns: 1fr;
    }

    .kader-activation .activation-device-info strong {
        font-size: 14px;
    }

    .kader-activation .activation-device-info span {
        font-size: 12px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .kader-activation .activation-banner {
        padding: 20px;
        gap: 20px;
    }

    .kader-activation .activation-banner-main {
        flex-direction: column;
        align-items: flex-start;
    }

    .kader-activation .activation-banner-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
    }

    .kader-activation .activation-banner-icon svg {
        width: 26px;
        height: 26px;
    }

    .kader-activation .activation-banner-logo {
        width: 70px;
    }

    .kader-activation .activation-date {
        padding: 10px;
    }

    .kader-activation .activation-date strong {
        font-size: 11px;
    }

    .kader-activation .activation-profile {
        flex-wrap: wrap;
        padding: 14px;
        border-radius: 20px;
    }

    .kader-activation .activation-avatar {
        width: 54px;
        height: 54px;
    }

    .kader-activation .activation-profile form {
        width: 100%;
    }

    .kader-activation .activation-switch-btn {
        width: 100%;
    }

    .kader-activation .activation-keypad {
        gap: 8px;
    }

    .kader-activation .activation-key {
        min-height: 56px;
        font-size: 24px;
    }

    .kader-activation .activation-key-action {
        font-size: 12px;
    }

    .kader-activation .activation-device {
        flex-wrap: wrap;
        border-radius: 20px;
    }

    .kader-activation .activation-device-status {
        width: 100%;
        flex-direction: row;
        align-items: center;
        padding-left: 50px;
    }

    .kader-activation .activation-submit-group {
        width: 100%;
        align-items: center;
    }

    .kader-activation .activation-submit-btn {
        width: 100%;
        font-size: 13px;
    }

}

</style>
