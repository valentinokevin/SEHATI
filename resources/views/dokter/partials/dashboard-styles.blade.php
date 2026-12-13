
<style>

/* =========================================
   SEHATI - Doctor Dashboard
   Screen: D02
   ========================================= */

.doctor-dashboard {
    --doctor-dark: #164e4a;
    --doctor-teal: #0e766e;
    --doctor-light: #e5f5f4;
    --doctor-green: #08766e;
    --doctor-yellow: #a16207;
    --doctor-red: #b91c1c;

    color: #173c39;
    background: #ffffff;
    border-radius: 24px;
    overflow: hidden;
    font-family: Arial, sans-serif;
}

/* Navbar */

.doctor-dashboard .doctor-navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 24px;
    padding: 16px 28px;
    background: var(--doctor-light);
    border-radius: 0 0 20px 20px;
}

.doctor-dashboard .doctor-brand {
    color: var(--doctor-teal);
    text-decoration: none;
    font-size: 24px;
    font-weight: 800;
}

.doctor-dashboard .doctor-brand small {
    display: block;
    font-size: 9px;
    font-weight: 400;
}

.doctor-dashboard .doctor-nav-menu {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 4px;
    background: white;
    border-radius: 50px;
}

.doctor-dashboard .doctor-nav-menu a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 8px 20px;
    border-radius: 50px;
    color: var(--doctor-dark);
    text-decoration: none;
    font-size: 13px;
    transition: background-color .2s;
}

.doctor-dashboard .doctor-nav-menu a:hover {
    background: #e5f5f4;
}

.doctor-dashboard .doctor-nav-menu a.active {
    color: white;
    background: var(--doctor-dark);
}

.doctor-dashboard .doctor-account {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    color: var(--doctor-dark);
    text-decoration: none;
    font-size: 12px;
    min-height: 44px;
}

.doctor-dashboard .doctor-account-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    background: var(--doctor-dark);
    color: white;
    border-radius: 50%;
}

/* Main content */

.doctor-dashboard .doctor-dashboard-content {
    padding: 70px 28px 36px;
    background: linear-gradient(
        180deg,
        #ffffff 0%,
        #e7faf8 35%,
        #e7faf8 85%,
        #ffffff 100%
    );
}

/* Statistic cards */

.doctor-dashboard .doctor-stat-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 30px;
}

.doctor-dashboard .doctor-stat-card {
    background: white;
    border-radius: 30px;
    padding: 22px 18px;
    min-height: 190px;
    box-shadow: 0 12px 28px rgba(14, 118, 110, .05);
}

.doctor-dashboard .doctor-stat-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
}

.doctor-dashboard .doctor-stat-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #dff2ef;
    color: var(--doctor-dark);
    font-size: 22px;
    font-weight: 700;
}

.doctor-dashboard .doctor-stat-value {
    font-size: clamp(23px, 2.5vw, 34px);
    font-weight: 800;
    color: var(--doctor-dark);
    line-height: 1.2;
}

.doctor-dashboard .doctor-stat-card h2 {
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 6px;
}

.doctor-dashboard .doctor-stat-card p {
    font-size: 12px;
    line-height: 1.6;
    color: #52615e;
    margin-bottom: 8px;
}

.doctor-dashboard .doctor-stat-card small {
    font-size: 11px;
}

.doctor-dashboard .stat-green .doctor-stat-value {
    color: var(--doctor-green);
}

.doctor-dashboard .stat-yellow .doctor-stat-icon {
    color: var(--doctor-yellow);
    background: #fef3c7;
}

.doctor-dashboard .stat-red .doctor-stat-icon {
    color: var(--doctor-red);
    background: #fee2e2;
}

.doctor-dashboard .stat-red .doctor-stat-value,
.doctor-dashboard .doctor-emergency-text {
    color: var(--doctor-red);
}

.doctor-dashboard .doctor-progress-empty {
    height: 6px;
    background: #e5f2ef;
    border-radius: 10px;
    margin-top: 14px;
}

/* Donut chart */

.doctor-dashboard .doctor-chart-card {
    background: white;
    padding: 28px;
    border-radius: 32px;
    box-shadow: 0 12px 28px rgba(14, 118, 110, .05);
}

.doctor-dashboard .doctor-chart-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.doctor-dashboard .doctor-chart-header h2 {
    font-size: 20px;
    font-weight: 700;
    color: var(--doctor-dark);
    margin: 0;
}

.doctor-dashboard .doctor-case-badge {
    background: #e4f2ef;
    border-radius: 20px;
    padding: 5px 12px;
    font-size: 12px;
    white-space: nowrap;
}

.doctor-dashboard .doctor-chart-area {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 245px;
    padding: 20px 0;
}

.doctor-dashboard .doctor-donut {
    display: grid;
    place-items: center;
    width: 165px;
    height: 165px;
    border-radius: 50%;
    background: #deecea;
}

.doctor-dashboard .doctor-donut-center {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 122px;
    height: 122px;
    background: white;
    border-radius: 50%;
}

.doctor-dashboard .doctor-donut-center strong {
    color: var(--doctor-dark);
    font-size: 34px;
    line-height: 1.1;
}

.doctor-dashboard .doctor-donut-center span {
    font-size: 11px;
    letter-spacing: 1px;
}

.doctor-dashboard .doctor-empty-text {
    margin: 12px 0 0;
    font-size: 13px;
    color: #52615e;
}

.doctor-dashboard .doctor-chart-legend {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.doctor-dashboard .doctor-legend-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
}

.doctor-dashboard .legend-dot {
    display: inline-block;
    width: 11px;
    height: 11px;
    border-radius: 50%;
    margin-right: 8px;
}

.doctor-dashboard .legend-green {
    background: var(--doctor-green);
}

.doctor-dashboard .legend-yellow {
    background: #d4a51d;
}

.doctor-dashboard .legend-red {
    background: var(--doctor-red);
}

/* Bottom section */

.doctor-dashboard .doctor-bottom-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 24px;
    padding: 30px 36px 45px;
}

.doctor-dashboard .doctor-bottom-brand {
    display: flex;
    flex-direction: column;
    color: var(--doctor-teal);
}

.doctor-dashboard .doctor-bottom-brand strong {
    font-size: 36px;
    font-weight: 800;
}

.doctor-dashboard .doctor-bottom-brand span {
    font-size: 11px;
}

.doctor-dashboard .doctor-appointment-btn {
    background: var(--doctor-dark);
    color: white;
    border-radius: 16px;
    padding: 14px 32px;
    font-weight: 600;
    min-height: 44px;
}

.doctor-dashboard .doctor-appointment-btn:hover {
    background: var(--doctor-teal);
    color: white;
}

/* Responsive */

@media (max-width: 1199px) {
    .doctor-dashboard .doctor-stat-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 767px) {
    .doctor-dashboard .doctor-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .doctor-dashboard .doctor-navbar {
        flex-wrap: wrap;
        padding: 16px;
    }

    .doctor-dashboard .doctor-nav-menu {
        order: 3;
        width: 100%;
        flex-wrap: wrap;
        justify-content: center;
    }

    .doctor-dashboard .doctor-nav-menu a {
        padding: 8px 12px;
    }

    .doctor-dashboard .doctor-dashboard-content {
        padding: 30px 16px;
    }

    .doctor-dashboard .doctor-bottom-section {
        flex-direction: column;
    }
}

@media (max-width: 420px) {
    .doctor-dashboard .doctor-stat-grid {
        grid-template-columns: 1fr;
    }

    .doctor-dashboard .doctor-chart-card {
        padding: 20px;
    }
}

/* Logo SEHATI */
.doctor-navbar-logo {
    width: 70px;
    height: auto;
    object-fit: contain;
    display: block;
}

.doctor-footer-logo {
    width: 170px;
    height: auto;
    object-fit: contain;
    display: block;
}

@media (max-width: 767px) {
    .doctor-navbar-logo {
        width: 60px;
    }

    .doctor-footer-logo {
        width: 120px;
    }
}

/* Menu Informasi Akun */

.doctor-dashboard .doctor-account,
.doctor-dashboard .doctor-account.active {
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 0;
    background: transparent;
    border: none;
    color: #173c39;
    text-decoration: none;
    font-family: Georgia, serif;
    font-size: 13px;
    font-weight: 400;
}

/* Lingkaran ikon akun */

.doctor-dashboard .doctor-account-icon,
.doctor-dashboard .doctor-account.active .doctor-account-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 38px;
    border-radius: 50px;
    background: #034b53;
    color: #ffffff;
    transition: background-color .2s;
}

.doctor-dashboard .doctor-account-icon svg {
    width: 20px;
    height: 20px;
}

/* Efek hover */

.doctor-dashboard .doctor-account:hover,
.doctor-dashboard .doctor-account.active:hover {
    background: transparent;
    color: #0e766e;
}

.doctor-dashboard .doctor-account:hover .doctor-account-icon {
    background: #0e766e;
}
</style>
