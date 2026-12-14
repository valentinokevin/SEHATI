
<style>

/* =========================================
   SEHATI - Jadwal Telemedicine
   Screen: D08
   Revisi Ketersediaan & Penjadwalan Ulang
   ========================================= */

.doctor-appointment {
    --appointment-primary: #087e80;
    --appointment-dark: #164e4a;
    --appointment-light: #e3f5f4;
    --appointment-text: #173c39;
    --appointment-muted: #526561;
    --appointment-border: #dce9e6;
}

.doctor-appointment [hidden] {
    display: none !important;
}

/* =========================================
   STATUS PELAYANAN
   ========================================= */

.doctor-appointment .appointment-stat-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
    padding: 18px;
}

.doctor-appointment .appointment-stat {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.doctor-appointment .appointment-stat span {
    color: var(--appointment-muted);
    font-size: 12px;
}

.doctor-appointment .appointment-stat strong {
    color: var(--appointment-primary);
    font-size: clamp(21px, 2.5vw, 29px);
    font-weight: 700;
}

.doctor-appointment .appointment-stat small {
    color: #647773;
    font-size: 12px;
}

/* =========================================
   INFORMASI DOKTER
   ========================================= */

.doctor-appointment .appointment-doctor {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 18px;
}

.doctor-appointment .appointment-avatar {
    display: grid;
    place-items: center;
    width: 54px;
    height: 54px;
    flex-shrink: 0;
    background: var(--appointment-light);
    border-radius: 50%;
    color: var(--appointment-dark);
}

.doctor-appointment .appointment-doctor strong {
    display: block;
    color: var(--appointment-text);
    font-size: 17px;
    font-weight: 600;
}

.doctor-appointment .appointment-doctor small {
    display: block;
    color: var(--appointment-muted);
    font-size: 12px;
    margin-top: 4px;
}

.doctor-appointment .appointment-description {
    font-size: 13px;
    line-height: 1.7;
    color: var(--appointment-muted);
    margin-bottom: 20px;
}

/* =========================================
   PEMILIHAN TANGGAL
   ========================================= */

.doctor-appointment .appointment-date-panel {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    gap: 18px;
    margin-bottom: 24px;
}

.doctor-appointment .appointment-date-group,
.doctor-appointment .appointment-capacity {
    background: var(--appointment-light);
    border-radius: 16px;
    padding: 18px;
}

.doctor-appointment .appointment-date-group label,
.doctor-appointment .appointment-capacity span {
    display: block;
    font-size: 11px;
    font-weight: 500;
    color: var(--appointment-muted);
    margin-bottom: 10px;
}

.doctor-appointment .appointment-date-group input {
    width: 100%;
    min-height: 46px;
    border: 1px solid var(--appointment-border);
    background: #ffffff;
    border-radius: 10px;
    color: var(--appointment-text);
    padding: 10px 14px;
    font-size: 14px;
}

.doctor-appointment .appointment-date-group input:focus {
    border-color: var(--appointment-primary);
    box-shadow: 0 0 0 3px rgba(8, 126, 128, .12);
}

.doctor-appointment .appointment-capacity {
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.doctor-appointment .appointment-capacity strong {
    color: var(--appointment-primary);
    font-size: 28px;
    font-weight: 700;
    line-height: 1.2;
}

.doctor-appointment .appointment-capacity small {
    margin-top: 5px;
    color: var(--appointment-muted);
    font-size: 12px;
}

/* =========================================
   DAFTAR SLOT KONSULTASI
   ========================================= */

.doctor-appointment .appointment-slot-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.doctor-appointment .appointment-slot {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr)
                           minmax(0, 1fr)
                           70px;
    align-items: center;
    gap: 16px;
    min-height: 80px;
    padding: 16px 20px;
    background: #ffffff;
    border: 1px solid var(--appointment-border);
    border-radius: 14px;
    transition: border-color .2s;
}

.doctor-appointment .appointment-slot:hover {
    border-color: #a6d5cf;
}

.doctor-appointment .appointment-slot-time {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.doctor-appointment .appointment-slot-time span {
    color: var(--appointment-muted);
    font-size: 11px;
}

.doctor-appointment .appointment-slot-time strong {
    color: var(--appointment-text);
    font-size: 15px;
    font-weight: 600;
}

/* =========================================
   STATUS SLOT
   ========================================= */

.doctor-appointment .slot-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: fit-content;
    max-width: 100%;
    padding: 8px 13px;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.5;
    border-radius: 20px;
    text-align: center;
}

.doctor-appointment .slot-status[data-status="available"],
.doctor-appointment .slot-status[data-status="confirmed"] {
    background: #dcfce7;
    color: #166534;
}

.doctor-appointment .slot-status[data-status="unavailable"],
.doctor-appointment .slot-status[data-status="unknown"] {
    background: #f1f5f9;
    color: #475569;
}

.doctor-appointment .slot-status[data-status="booked"] {
    background: var(--appointment-light);
    color: var(--appointment-dark);
}

.doctor-appointment .slot-status[data-status="pending"] {
    background: #fef3c7;
    color: #92400e;
}

/* =========================================
   TOGGLE KETERSEDIAAN
   ========================================= */

.doctor-appointment .appointment-switch {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    margin: 0;
    min-height: 44px;
}

.doctor-appointment .appointment-switch .form-check-input {
    width: 50px;
    height: 28px;
    margin: 0;
    cursor: pointer;
    background-color: #b2bfbd;
    border-color: #b2bfbd;
}

.doctor-appointment .appointment-switch
.form-check-input:checked {
    background-color: var(--appointment-primary);
    border-color: var(--appointment-primary);
}

.doctor-appointment .appointment-switch
.form-check-input:focus {
    border-color: var(--appointment-primary);
    box-shadow: 0 0 0 3px rgba(8, 126, 128, .15);
}

.doctor-appointment .appointment-switch
.form-check-input:disabled {
    cursor: not-allowed;
    opacity: .5;
}

.doctor-appointment .appointment-slot-note {
    background: var(--appointment-light);
    border-radius: 14px;
    padding: 16px 18px;
    margin-top: 20px;
    color: var(--appointment-muted);
    font-size: 13px;
}

.doctor-appointment .appointment-slot-note strong {
    display: block;
    color: var(--appointment-dark);
    margin-bottom: 8px;
}

.doctor-appointment .appointment-slot-note p {
    margin: 0 0 6px;
    line-height: 1.7;
}

.doctor-appointment .appointment-slot-note p:last-child {
    margin-bottom: 0;
}

/* =========================================
   SECTION HEADER
   ========================================= */

.doctor-appointment .appointment-section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
}

.doctor-appointment .appointment-section-header h2 {
    margin: 0;
}

.doctor-appointment .appointment-request-count {
    background: #fef3c7;
    color: #92400e;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

/* =========================================
   PENJADWALAN ULANG
   ========================================= */

.doctor-appointment .reschedule-card {
    background: #ffffff;
    border: 1px solid var(--appointment-border);
    border-radius: 18px;
    padding: 24px;
}

.doctor-appointment .reschedule-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
}

.doctor-appointment .reschedule-header h3 {
    color: var(--appointment-text);
    font-size: 17px;
    font-weight: 700;
    margin: 0 0 5px;
}

.doctor-appointment .reschedule-header small {
    font-size: 12px;
    color: var(--appointment-muted);
}

.doctor-appointment .reschedule-date-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr)
                           40px
                           minmax(0, 1fr);
    gap: 14px;
    align-items: center;
    margin-bottom: 20px;
}

.doctor-appointment .reschedule-date {
    padding: 18px;
    border-radius: 14px;
}

.doctor-appointment .old-schedule {
    background: #f1f5f9;
}

.doctor-appointment .new-schedule {
    background: var(--appointment-light);
}

.doctor-appointment .reschedule-date span {
    display: block;
    font-size: 11px;
    color: var(--appointment-muted);
    margin-bottom: 8px;
}

.doctor-appointment .reschedule-date strong {
    display: block;
    font-size: 15px;
    font-weight: 600;
    color: var(--appointment-text);
}

.doctor-appointment .reschedule-date p {
    color: var(--appointment-muted);
    font-size: 13px;
    margin: 5px 0 0;
}

.doctor-appointment .reschedule-arrow {
    text-align: center;
    color: var(--appointment-primary);
    font-size: 28px;
}

.doctor-appointment .reschedule-reason {
    background: #f8fbfa;
    padding: 14px 16px;
    border-radius: 12px;
}

.doctor-appointment .reschedule-reason span {
    font-size: 11px;
    color: var(--appointment-muted);
}

.doctor-appointment .reschedule-reason p {
    font-size: 13px;
    line-height: 1.7;
    color: var(--appointment-text);
    margin: 8px 0 0;
}

.doctor-appointment .reschedule-message {
    font-size: 13px;
    line-height: 1.7;
    color: var(--appointment-muted);
    margin: 16px 0;
}

.doctor-appointment .reschedule-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 12px;
}

/* =========================================
   DAFTAR RESERVASI
   ========================================= */

.doctor-appointment .appointment-date-badge {
    background: var(--appointment-light);
    color: var(--appointment-dark);
    padding: 8px 14px;
    font-size: 12px;
    border-radius: 20px;
}

.doctor-appointment .appointment-reservation-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.doctor-appointment .reservation-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr)
                           minmax(0, 1fr)
                           minmax(0, .8fr)
                           minmax(0, 1fr);
    align-items: center;
    gap: 16px;
    padding: 20px;
    background: #ffffff;
    border: 1px solid var(--appointment-border);
    border-radius: 16px;
}

.doctor-appointment .reservation-time,
.doctor-appointment .reservation-patient {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.doctor-appointment .reservation-time span,
.doctor-appointment .reservation-patient span {
    font-size: 11px;
    color: var(--appointment-muted);
}

.doctor-appointment .reservation-time strong,
.doctor-appointment .reservation-patient strong {
    color: var(--appointment-text);
    font-size: 14px;
    font-weight: 600;
}

.doctor-appointment .reservation-patient small {
    color: var(--appointment-muted);
    font-size: 11px;
}

.doctor-appointment .reservation-action .review-btn {
    width: 100%;
    min-height: 46px;
    padding: 12px 14px;
    font-size: 12px;
}

/* =========================================
   EMPTY STATE
   ========================================= */

.doctor-appointment .appointment-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 32px 20px;
    background: #ffffff;
    border: 1px dashed #c8ddda;
    border-radius: 16px;
    text-align: center;
    color: var(--appointment-muted);
}

.doctor-appointment .appointment-empty svg {
    color: var(--appointment-primary);
}

.doctor-appointment .appointment-empty strong {
    font-size: 15px;
    color: var(--appointment-dark);
}

.doctor-appointment .appointment-empty p {
    font-size: 13px;
    margin: 0;
}

/* =========================================
   INFORMASI PELAYANAN
   ========================================= */

.doctor-appointment .appointment-service-note {
    padding: 24px 28px;
    background: #f1fafa;
    border-radius: 24px;
    margin-bottom: 24px;
}

.doctor-appointment .appointment-service-note h2 {
    font-size: 18px;
    font-weight: 700;
    color: var(--appointment-primary);
    margin-bottom: 14px;
}

.doctor-appointment .appointment-service-note p {
    color: var(--appointment-muted);
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 8px;
}

.doctor-appointment .appointment-emergency-note {
    color: #b8191e !important;
    margin-bottom: 0 !important;
}

/* =========================================
   LOGO BAWAH
   ========================================= */

.doctor-appointment .review-bottom-section {
    justify-content: flex-start;
    align-items: flex-start;
}

.doctor-appointment .review-bottom-section
.doctor-bottom-brand {
    align-items: flex-start;
}

/* =========================================
   RESPONSIVE TABLET
   ========================================= */

@media (max-width: 991px) {

    .doctor-appointment .reservation-card {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .doctor-appointment .reservation-action {
        grid-column: 1 / -1;
    }

    .doctor-appointment .appointment-stat-grid {
        gap: 16px;
        padding: 12px 0;
    }

    .doctor-appointment .reschedule-date-grid {
        gap: 10px;
    }

}

/* =========================================
   RESPONSIVE MOBILE
   ========================================= */

@media (max-width: 575px) {

    .doctor-appointment .appointment-stat-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .doctor-appointment .appointment-date-panel {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .doctor-appointment .appointment-slot {
        grid-template-columns: minmax(0, 1fr) 60px;
        gap: 10px;
        padding: 14px;
    }

    .doctor-appointment .appointment-slot-state {
        grid-column: 1;
        grid-row: 2;
    }

    .doctor-appointment .appointment-switch {
        grid-column: 2;
        grid-row: 1 / 3;
    }

    .doctor-appointment .reschedule-card {
        padding: 16px;
    }

    .doctor-appointment .reschedule-date-grid {
        grid-template-columns: 1fr;
    }

    .doctor-appointment .reschedule-arrow {
        transform: rotate(90deg);
    }

    .doctor-appointment .reschedule-actions {
        flex-direction: column;
    }

    .doctor-appointment .reschedule-actions .review-btn {
        width: 100%;
    }

    .doctor-appointment .reservation-card {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .doctor-appointment .appointment-service-note {
        padding: 20px;
    }

}

</style>
