
<style>

/* =========================================
   SEHATI - Antrean Kasus Dokter
   Screen: D03
   ========================================= */

.doctor-queue {
    --queue-dark: #034b53;
    --queue-light: #e3f5f4;
    --queue-red: #b8191e;
    --queue-red-light: #fbd9d6;
    --queue-yellow: #997700;
    --queue-yellow-light: #fff3c4;
}

/* Main content */

.doctor-queue .queue-content {
    padding: 42px 22px 50px;
    background: linear-gradient(
        180deg,
        #ffffff 0%,
        #e7faf9 20%,
        #e7faf9 75%,
        #ffffff 100%
    );
}

.doctor-queue .queue-integration-note {
    color: #526561;
    background: #f3f8f7;
    border: 1px solid #dce9e6;
    border-radius: 12px;
    padding: 12px 16px;
    margin-bottom: 20px;
    font-size: 13px;
}

/* Two-column layout */

.doctor-queue .queue-grid {
    display: grid;
    grid-template-columns: minmax(0, 42fr)
                           minmax(0, 58fr);
    gap: 16px;
    align-items: start;
}

.doctor-queue .queue-column {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

/* Section headers */

.doctor-queue .queue-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px;
    min-height: 54px;
    border-radius: 50px;
}

.doctor-queue .queue-section-header h2 {
    font-size: clamp(12px, 1.2vw, 16px);
    font-weight: 700;
    margin: 0;
}

.doctor-queue .queue-red .queue-section-header {
    background: var(--queue-red-light);
    color: #990b19;
}

.doctor-queue .queue-yellow .queue-section-header {
    background: var(--queue-yellow-light);
    color: var(--queue-yellow);
}

.doctor-queue .queue-count {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    color: white;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.doctor-queue .queue-red .queue-count {
    background: var(--queue-red);
}

.doctor-queue .queue-yellow .queue-count {
    background: var(--queue-dark);
}

/* Patient card */

.doctor-queue .queue-patient-card {
    background: white;
    padding: 22px;
    border-radius: 32px;
    box-shadow: 0 12px 24px rgba(3, 75, 83, .07);
}

.doctor-queue .queue-patient-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
}

.doctor-queue .queue-avatar {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #d8eeec;
    color: var(--queue-dark);
    font-size: 17px;
    font-weight: 700;
}

.doctor-queue .queue-yellow .queue-avatar {
    background: var(--queue-yellow-light);
    color: var(--queue-yellow);
}

.doctor-queue .queue-patient-identity {
    flex: 1;
    min-width: 0;
}

.doctor-queue .queue-patient-identity h3 {
    font-size: 19px;
    font-weight: 700;
    color: #182b2b;
    margin: 0 0 4px;
}

.doctor-queue .queue-patient-identity p {
    font-size: 11px;
    color: #526561;
    margin: 0;
}

.doctor-queue .queue-time {
    font-size: 11px;
    color: #526561;
    white-space: nowrap;
    align-self: flex-start;
}

/* Patient status tags */

.doctor-queue .queue-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 16px;
}

.doctor-queue .queue-tag {
    background: var(--queue-light);
    color: var(--queue-dark);
    border-radius: 20px;
    padding: 5px 10px;
    font-size: 11px;
    font-weight: 600;
}

.doctor-queue .queue-tag-yellow {
    background: var(--queue-yellow-light);
    color: var(--queue-yellow);
}

/* Vital signs */

.doctor-queue .queue-vitals {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 7px;
    margin-bottom: 16px;
}

.doctor-queue .queue-vital {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 5px;
    min-height: 82px;
    padding: 10px;
    background: var(--queue-light);
}

.doctor-queue .queue-vital span {
    font-size: 10px;
    font-weight: 600;
    letter-spacing: .5px;
    overflow-wrap: anywhere;
}

.doctor-queue .queue-vital strong {
    color: var(--queue-dark);
    font-size: clamp(20px, 2vw, 30px);
    line-height: 1;
    font-weight: 800;
}

.doctor-queue .queue-vital small {
    font-size: 11px;
    color: #526561;
}

/* Anamnesis */

.doctor-queue .queue-anamnesis {
    background: var(--queue-light);
    padding: 14px;
    min-height: 80px;
    margin-bottom: 16px;
}

.doctor-queue .queue-anamnesis h4 {
    font-size: 12px;
    font-weight: 700;
    margin: 0 0 8px;
}

.doctor-queue .queue-anamnesis p {
    margin: 0;
    font-size: 13px;
    line-height: 1.6;
    color: #354c49;
}

.doctor-queue .queue-red-text {
    color: var(--queue-red);
}

/* Detail buttons */

.doctor-queue .queue-detail-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    min-height: 44px;
    padding: 12px 18px;
    border: none;
    border-radius: 50px;
    color: white;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: background-color .2s;
}

.doctor-queue .queue-btn-red {
    background: var(--queue-red);
}

.doctor-queue .queue-btn-yellow {
    background: #eab308;
    color: #493500;
}

.doctor-queue .queue-btn-yellow:hover {
    background: #d4a017;
    color: #493500;
}

.doctor-queue .queue-btn-red:hover {
    background: #990b19;
    color: #ffffff;
}

.doctor-queue .queue-detail-btn:disabled {
    opacity: .65;
    cursor: not-allowed;
}

/* Bottom logo */

.doctor-queue .queue-bottom-section-only {
    justify-content: flex-start;
    padding: 34px 24px 10px;
}

.doctor-queue .queue-bottom-section-only .doctor-bottom-brand {
    align-items: flex-start;
}

.doctor-queue .queue-bottom-section-only .doctor-footer-logo {
    width: 170px;
    height: auto;
    display: block;
    object-fit: contain;
}

/* Responsive */

@media (max-width: 991px) {

    .doctor-queue .queue-grid {
        grid-template-columns: 1fr;
    }

    .doctor-queue .queue-bottom-brand {
        display: none;
    }

    .doctor-queue .queue-content {
        padding: 26px 16px;
    }

}

@media (max-width: 575px) {

    .doctor-queue .queue-patient-card {
        padding: 16px;
        border-radius: 24px;
    }

    .doctor-queue .queue-patient-header {
        flex-wrap: wrap;
    }

    .doctor-queue .queue-vitals {
        gap: 4px;
    }

    .doctor-queue .queue-vital {
        padding: 8px;
    }

    .doctor-queue .queue-section-header {
        padding: 12px;
    }

}

</style>
