
<nav class="doctor-navbar" aria-label="Navigasi portal dokter">

    <a href="{{ route('dokter.dashboard') }}"
   class="doctor-brand">
    <img src="{{ asset('images/dokter/logo-sehati.png') }}"
         alt="Logo SEHATI"
         class="doctor-navbar-logo">
    </a>

    <div class="doctor-nav-menu">

        <a href="{{ route('dokter.dashboard') }}"
           class="{{ request()->routeIs('dokter.dashboard') ? 'active' : '' }}">
            Home
        </a>

        <a href="{{ route('dokter.queue.index') }}"
            class="{{ request()->routeIs(
                'dokter.queue.*',
                'dokter.review.*',
                'dokter.prescription.*',
                'dokter.referral.*',
                'dokter.appointment.*',
                'dokter.telemedicine.*'
            ) ? 'active' : '' }}">
                Pesan Masuk
        </a>

        <a href="{{ route('dokter.history.index') }}"
           class="{{ request()->routeIs('dokter.history.*') ? 'active' : '' }}">
            Riwayat Pasien
        </a>

    </div>

    <a href="{{ route('dokter.profile.edit') }}"
        class="doctor-account {{ request()->routeIs('dokter.profile.*') ? 'active' : '' }}">
        
        <span class="doctor-account-icon">
            <svg width="20" height="20"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8"
                 aria-hidden="true">
                <circle cx="12" cy="8" r="3"/>
                <path d="M5 21v-3a7 7 0 0 1 14 0v3z"/>
            </svg>
        </span>

        <span>Informasi Akun</span>

    </a>

</nav>
