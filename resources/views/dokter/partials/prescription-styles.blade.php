
<style>

/* =========================================
   SEHATI - Pembuatan Resep Digital
   Screen: D07
   ========================================= */

.doctor-prescription {
    --prescription-yellow: #fff3cf;
    --prescription-light: #e3f5f4;
    --prescription-primary: #087e80;
    --prescription-danger: #b8191e;
}

/* Data pasien dan peringatan */

.doctor-prescription .prescription-warning {
    background: var(--prescription-yellow);
}

.doctor-prescription .prescription-patient-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 16px;
}

.doctor-prescription .prescription-allergy {
    color: var(--prescription-danger);
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 0;
}

/* Formulir resep */

.doctor-prescription .prescription-fields {
    min-width: 0;
    margin: 0;
    padding: 0;
    border: 0;
}

.doctor-prescription .prescription-form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.doctor-prescription .review-form-group {
    margin-bottom: 0;
    min-width: 0;
    padding: 14px 16px;
}

.doctor-prescription .review-form-group label {
    font-size: 11px;
    margin-bottom: 8px;
    color: #526561;
}

/* Input */

.doctor-prescription .prescription-input {
    width: 100%;
    min-height: 44px;
    padding: 10px 8px;
    border: 1px solid transparent;
    border-radius: 8px;
    background-color: rgba(255, 255, 255, .45);
    font-size: 14px;
    color: #173c39;
    transition: border-color .2s,
                background-color .2s;
}

.doctor-prescription .prescription-input:focus {
    background-color: #ffffff;
    border-color: var(--prescription-primary);
    box-shadow: 0 0 0 3px rgba(8, 126, 128, .12);
}

.doctor-prescription .prescription-input::placeholder {
    color: #647773;
}

.doctor-prescription .prescription-input[readonly] {
    background: #dcefeb;
}

.doctor-prescription textarea.prescription-input {
    min-height: 80px;
    resize: vertical;
}

.doctor-prescription .prescription-wide {
    grid-column: 1 / -1;
}

/* Keterangan simulasi */

.doctor-prescription .prescription-disclaimer {
    color: #526561;
    font-size: 13px;
    line-height: 1.6;
    margin: 18px 0 0;
}

/* Responsive */

@media (max-width: 991px) {

    .doctor-prescription .prescription-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 575px) {

    .doctor-prescription .prescription-form-grid,
    .doctor-prescription .prescription-patient-grid {
        grid-template-columns: 1fr;
    }

    .doctor-prescription .review-form-group {
        padding: 12px;
    }

}

</style>
