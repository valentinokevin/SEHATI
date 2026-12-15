
<style>

/* =========================================
   SEHATI - Riwayat Pasien
   Screen: D11
   ========================================= */

.doctor-history {
    --history-primary: #087e80;
    --history-dark: #034b53;
    --history-light: #e3f5f4;
    --history-bg: #f1fafa;
    --history-muted: #526561;
    --history-danger: #b8191e;
    --history-danger-light: #fbd9d6;
}

.doctor-history [hidden] {
    display: none !important;
}

/* =========================================
   MAIN CONTENT
   ========================================= */

.doctor-history .history-content {
    padding: 36px;
    background: linear-gradient(
        180deg,
        #ffffff 0%,
        #e7faf9 18%,
        #e7faf9 75%,
        #ffffff 100%
    );
}

/* =========================================
   HEADER HALAMAN
   ========================================= */

.doctor-history .history-header {
    margin: 12px 0 28px;
}

.doctor-history .history-header h1 {
    font-family: Georgia, serif;
    font-size: clamp(25px, 3vw, 34px);
    font-weight: 700;
    line-height: 1.4;
    color: var(--history-dark);
    margin-bottom: 10px;
}

.doctor-history .history-header p {
    font-size: 14px;
    color: var(--history-muted);
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   STATISTIK RIWAYAT
   ========================================= */

.doctor-history .history-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 28px;
}

.doctor-history .history-stat-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px 16px;
    min-height: 98px;
    background: #ffffff;
    border-radius: 26px;
    box-shadow: 0 3px 12px rgba(14, 118, 110, .04);
}

.doctor-history .history-stat-icon {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--history-light);
    color: var(--history-dark);
}

.doctor-history .history-stat-card:nth-child(2)
.history-stat-icon {
    background: #9ceee8;
}

.doctor-history .history-stat-body {
    min-width: 0;
}

.doctor-history .history-stat-body > span {
    display: block;
    color: var(--history-muted);
    font-size: 10px;
    font-weight: 600;
    line-height: 1.5;
    margin-bottom: 5px;
}

.doctor-history .history-stat-value {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 6px;
}

.doctor-history .history-stat-value strong {
    color: var(--history-dark);
    font-family: Georgia, serif;
    font-size: 30px;
    font-weight: 700;
    line-height: 1.2;
}

.doctor-history .history-stat-value small {
    font-size: 11px;
    color: var(--history-muted);
}

.doctor-history .history-stat-red
.history-stat-icon {
    background: var(--history-danger-light);
    color: var(--history-danger);
}

.doctor-history .history-stat-red
.history-stat-value strong {
    color: var(--history-danger);
}

/* =========================================
   SEARCH DAN FILTER
   ========================================= */

.doctor-history .history-search-card {
    padding: 22px;
    background: #ffffff;
    border-radius: 30px;
    margin-bottom: 28px;
}

.doctor-history .history-search-box {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 20px;
    min-height: 54px;
    border: 1px solid transparent;
    border-radius: 28px;
    background: var(--history-light);
    color: var(--history-muted);
}

.doctor-history .history-search-box:focus-within {
    border-color: var(--history-primary);
    box-shadow: 0 0 0 3px rgba(8, 126, 128, .10);
}

.doctor-history .history-search-box svg {
    flex-shrink: 0;
}

.doctor-history .history-search-box input {
    width: 100%;
    min-width: 0;
    min-height: 44px;
    border: none;
    outline: none;
    background: transparent;
    color: #173c39;
    font-size: 14px;
}

.doctor-history .history-search-box input::placeholder {
    color: #647773;
}

/* Filter */

.doctor-history .history-filter-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr))
                           minmax(0, .7fr);
    align-items: end;
    gap: 14px;
    margin-top: 20px;
}

.doctor-history .history-filter-group {
    min-width: 0;
}

.doctor-history .history-filter-group label {
    display: block;
    color: var(--history-muted);
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 8px;
}

.doctor-history .history-filter-group .form-control,
.doctor-history .history-filter-group .form-select {
    min-height: 44px;
    background-color: #f4fafa;
    color: #173c39;
    border: 1px solid #dce9e6;
    border-radius: 12px;
    font-size: 13px;
}

.doctor-history .history-filter-group .form-control:focus,
.doctor-history .history-filter-group .form-select:focus {
    border-color: var(--history-primary);
    box-shadow: 0 0 0 3px rgba(8, 126, 128, .10);
}

.doctor-history .history-reset-group .review-btn {
    width: 100%;
    min-height: 44px;
    padding: 10px 16px;
    font-size: 13px;
}

/* =========================================
   HEADER DAFTAR RIWAYAT
   ========================================= */

.doctor-history .history-list-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin: 0 4px 20px;
}

.doctor-history .history-list-header h2 {
    font-size: 19px;
    font-weight: 700;
    color: var(--history-dark);
    margin: 0;
}

.doctor-history #history-result-count {
    font-size: 13px;
    color: var(--history-muted);
}

/* =========================================
   KARTU PASIEN
   ========================================= */

.doctor-history .history-patient-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.doctor-history .history-patient-card {
    padding: 24px;
    background: #ffffff;
    border: 1px solid #edf5f3;
    border-radius: 32px;
    box-shadow: 0 4px 14px rgba(14, 118, 110, .04);
}

.doctor-history .history-patient-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 20px;
}

/* =========================================
   IDENTITAS PASIEN
   ========================================= */

.doctor-history .history-identity {
    display: flex;
    align-items: flex-start;
    flex: 1;
    gap: 16px;
    min-width: 0;
}

.doctor-history .history-avatar {
    position: relative;
    display: grid;
    place-items: center;
    width: 64px;
    height: 64px;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--history-light);
    color: var(--history-primary);
}

.doctor-history .history-avatar-status {
    position: absolute;
    right: -3px;
    bottom: -3px;
    display: grid;
    place-items: center;
    width: 25px;
    height: 25px;
    background: var(--history-primary);
    border: 2px solid #ffffff;
    border-radius: 50%;
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
}

.doctor-history .history-patient-info {
    min-width: 0;
}

.doctor-history .history-name-line {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 8px;
}

.doctor-history .history-name-line h3 {
    margin: 0;
    color: var(--history-dark);
    font-family: Georgia, serif;
    font-size: 21px;
    font-weight: 700;
}

.doctor-history .history-tag,
.doctor-history .history-kiosk-tag {
    display: inline-flex;
    align-items: center;
    padding: 4px 9px;
    background: #edf5f4;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
    line-height: 1.5;
    color: #173c39;
}

.doctor-history .history-kiosk-tag {
    color: var(--history-primary);
}

.doctor-history .history-patient-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    color: var(--history-muted);
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 8px;
}

.doctor-history .history-patient-date {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 12px;
    color: var(--history-muted);
}

/* =========================================
   STATUS DAN TOMBOL DETAIL
   ========================================= */

.doctor-history .history-patient-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 10px;
    max-width: 100%;
}

.doctor-history .history-status-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 12px;
    border-radius: 20px;
    background: var(--history-light);
    color: var(--history-dark);
    font-size: 11px;
    font-weight: 600;
    text-align: center;
}

.doctor-history .history-detail-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 11px 16px;
    background: var(--history-light);
    border-radius: 24px;
    text-decoration: none;
    text-align: center;
    color: var(--history-dark);
    font-size: 12px;
    font-weight: 600;
    transition: background-color .2s;
}

.doctor-history .history-detail-btn:hover {
    background: #cce8e5;
    color: var(--history-dark);
}

/* =========================================
   CATATAN MEDIS DAN TINDAKAN
   ========================================= */

.doctor-history .history-record-summary {
    display: grid;
    grid-template-columns: minmax(0, .9fr)
                           minmax(0, 1.3fr);
    align-items: start;
    gap: 24px;
    padding: 20px;
    background: #edf9f8;
    border-radius: 22px;
}

.doctor-history .history-medical-note span,
.doctor-history .history-treatment span {
    display: block;
    font-size: 11px;
    color: var(--history-muted);
    font-weight: 500;
    margin-bottom: 8px;
}

.doctor-history .history-medical-note strong {
    display: block;
    color: var(--history-dark);
    font-size: 14px;
    font-weight: 600;
    line-height: 1.7;
}

.doctor-history .history-treatment p {
    font-size: 13px;
    color: #173c39;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   KARTU KASUS MERAH
   ========================================= */

.doctor-history .history-patient-red
.history-avatar {
    background: var(--history-danger-light);
    color: var(--history-danger);
}

.doctor-history .history-patient-red
.history-avatar-status {
    background: var(--history-danger);
}

.doctor-history .history-patient-red
.history-tag {
    background: var(--history-danger-light);
    color: var(--history-danger);
}

.doctor-history .history-patient-red
.history-status-badge {
    background: var(--history-danger-light);
    color: var(--history-danger);
}

.doctor-history .history-patient-red
.history-patient-date {
    color: var(--history-danger);
}

.doctor-history .history-patient-red
.history-record-summary {
    background: #fff2f2;
}

.doctor-history .history-patient-red
.history-medical-note span,
.doctor-history .history-patient-red
.history-treatment span {
    color: var(--history-danger);
}

.doctor-history .history-referral-btn {
    background: var(--history-danger);
    color: #ffffff;
}

.doctor-history .history-referral-btn:hover {
    background: #991b1b;
    color: #ffffff;
}

/* =========================================
   EMPTY STATE
   ========================================= */

.doctor-history .history-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 14px;
    padding: 50px 24px;
    background: #ffffff;
    border: 1px dashed #bcdad5;
    border-radius: 28px;
    text-align: center;
}

.doctor-history .history-empty svg {
    color: var(--history-primary);
}

.doctor-history .history-empty h3 {
    color: var(--history-dark);
    font-size: 19px;
    margin: 0;
}

.doctor-history .history-empty p {
    color: var(--history-muted);
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   LOGO POJOK KIRI BAWAH
   ========================================= */

.doctor-history .review-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
}

.doctor-history .review-bottom-section
.doctor-bottom-brand {
    align-items: flex-start;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 991px) {

    .doctor-history .history-content {
        padding: 24px 20px;
    }

    .doctor-history .history-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .doctor-history .history-filter-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .doctor-history .history-patient-header {
        flex-direction: column;
    }

    .doctor-history .history-patient-actions {
        flex-direction: row;
        flex-wrap: wrap;
        align-items: center;
        width: 100%;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .doctor-history .history-content {
        padding: 20px 14px;
    }

    .doctor-history .history-header h1 {
        font-size: 24px;
    }

    .doctor-history .history-stat-grid {
        gap: 10px;
    }

    .doctor-history .history-stat-card {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
        padding: 16px;
        border-radius: 20px;
    }

    .doctor-history .history-stat-value strong {
        font-size: 26px;
    }

    .doctor-history .history-stat-icon {
        width: 40px;
        height: 40px;
    }

    .doctor-history .history-search-card {
        padding: 16px;
        border-radius: 20px;
    }

    .doctor-history .history-filter-grid {
        grid-template-columns: 1fr;
    }

    .doctor-history .history-search-box {
        padding: 6px 12px;
    }

    .doctor-history .history-patient-card {
        padding: 18px;
        border-radius: 24px;
    }

    .doctor-history .history-identity {
        gap: 12px;
    }

    .doctor-history .history-avatar {
        width: 48px;
        height: 48px;
    }

    .doctor-history .history-avatar svg {
        width: 24px;
        height: 24px;
    }

    .doctor-history .history-name-line h3 {
        font-size: 18px;
    }

    .doctor-history .history-record-summary {
        grid-template-columns: 1fr;
        gap: 16px;
        padding: 16px;
        border-radius: 18px;
    }

    .doctor-history .history-patient-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .doctor-history .history-detail-btn {
        width: 100%;
    }

}

</style>
