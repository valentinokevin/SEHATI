<!doctype html>
<html lang="id" @auth data-sehati-session-page="true" data-sync-scope="{{ \App\Services\Synchronization\QueueScope::locator(request()) }}" @endauth>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SEHATI') | SEHATI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body.sehati-warga-body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #FFFFFF;
            color: #163E3A;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-bottom: 90px !important;
        }
        .font-serif-sehati {
            font-family: 'Lora', Georgia, serif;
        }
        .sehati-kiosk-topbar {
            order: -1;
            position: relative !important;
            top: auto !important;
            bottom: auto !important;
            width: 100%;
            background-color: #E7F4F1;
            border-bottom-left-radius: 22px;
            border-bottom-right-radius: 22px;
            padding: 12px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 1030;
        }
        .sehati-brand-lockup {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }
        .sehati-account-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            background-color: #FFFFFF;
            border: 1px solid #C6E2DC;
            color: #0B4F4A;
            padding: 4px 12px 4px 5px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            transition: all 0.18s ease;
        }
        .sehati-account-pill:hover,
        .sehati-account-pill.active {
            background-color: #0B4F4A;
            border-color: #0B4F4A;
            color: #FFFFFF;
        }
        .sehati-account-avatar {
            width: 28px;
            height: 28px;
            border-radius: 999px;
            background-color: #0B4F4A;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .sehati-account-pill:hover .sehati-account-avatar,
        .sehati-account-pill.active .sehati-account-avatar {
            background-color: #E7F4F1;
            color: #0B4F4A;
        }
        .sehati-nav-menu summary {
            list-style: none;
            cursor: pointer;
            font-size: 0.78rem;
            font-weight: 600;
            color: #0D655D;
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid #C6E2DC;
            padding: 6px 14px;
            border-radius: 999px;
        }
        .sehati-nav-menu summary::-webkit-details-marker {
            display: none;
        }
        .sehati-nav-popover {
            position: absolute;
            right: 24px;
            top: 64px;
            z-index: 1050;
            width: min(520px, 92vw);
            background: #FFFFFF;
            border: 1px solid #CBE4DF;
            border-radius: 16px;
            padding: 14px;
            box-shadow: 0 12px 30px rgba(9, 69, 63, 0.12);
        }
        .sehati-btn-primary {
            background-color: #0B4F4A;
            color: #FFFFFF;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.18s ease;
        }
        .sehati-btn-primary:hover, .sehati-btn-primary:focus {
            background-color: #083D39;
            color: #FFFFFF;
        }
        .sehati-btn-soft {
            background-color: #E7F4F1;
            color: #0D655D;
            border: none;
            border-radius: 12px;
            font-weight: 600;
        }
        .sehati-btn-soft:hover {
            background-color: #D5ECE7;
            color: #09453F;
        }
        main.sehati-warga-main {
            padding-bottom: 110px !important;
        }
        .sehati-kiosk-footer {
            margin-top: auto;
            padding: 20px 16px 24px;
            text-align: center;
            font-size: 0.78rem;
            color: #5C6F6D;
            background-color: #F7FCFB;
            border-top: 1px solid #E3ECEA;
        }
    </style>
    @stack('styles')
</head>
<body class="sehati-warga-body">
    <header class="sehati-kiosk-topbar">
        <a href="{{ route('warga.home') }}" class="sehati-brand-lockup" aria-label="Beranda SEHATI">
            <x-sehati-logo :height="46" />
        </a>

        @auth
        @php
            $allScreens = config('screens', []);
            $currentRole = auth()->user()->role->value;
            $isAccountActive = request()->routeIs('warga.history.*') || request()->routeIs('warga.profile.edit');
        @endphp
        <div class="d-flex align-items-center gap-2">
            <details class="sehati-nav-menu">
                <summary>Navigasi Layanan ({{ $screen['codes'] ?? 'W' }}) &#9662;</summary>
                <div class="sehati-nav-popover">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="small fw-bold text-secondary">Pindah Halaman Warga</span>
                        <form method="POST" action="{{ route('logout') }}" data-screening-logout class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="min-height:auto; font-size:0.75rem;">Tutup Sesi Kios</button>
                        </form>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($allScreens as $routeName => $item)
                            @if(($item['role'] ?? '') === $currentRole && $routeName !== 'dokter.login')
                                <a class="btn btn-sm {{ request()->routeIs($routeName) ? 'btn-success' : 'btn-outline-secondary' }}"
                                   style="min-height:auto; font-size:0.75rem; padding:3px 8px;"
                                   href="{{ route($routeName) }}">{{ $item['codes'] }}</a>
                            @endif
                        @endforeach
                    </div>
                </div>
            </details>

            {{-- Ikon Informasi Akun (Pojok Kanan Atas -> W28 Verifikasi Akses Riwayat) --}}
            <a href="{{ route('warga.history.verify') }}"
               title="Informasi Akun & Riwayat Pemeriksaan"
               aria-label="Informasi Akun"
               class="sehati-account-pill {{ $isAccountActive ? 'active' : '' }}">
                <span class="sehati-account-avatar" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </span>
                <span class="d-none d-sm-inline">Informasi Akun</span>
            </a>
        </div>
        @else
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('login') }}" class="btn btn-sm sehati-btn-primary px-3 py-1" style="min-height:auto;">Masuk Kios</a>
        </div>
        @endauth
    </header>

    <main class="container-fluid px-3 px-md-5 pt-4 flex-grow-1 d-flex flex-column justify-content-start sehati-warga-main">
        <aside class="container py-2 small">
    <a href="{{ route('warga.emergency.help') }}">Bantuan kios</a>
    <span class="ms-2">Untuk bantuan segera, hubungi langsung petugas kios.</span>
</aside>
@yield('content')
    </main>

    <footer class="sehati-kiosk-footer">
        <div class="mx-auto" style="max-width: 1060px;">
            <div>@yield('footer_text', '© 2026 SEHATI - Smart Telehealth Kiosk Berbasis IoT untuk Skrining Kesehatan Mandiri di Posyandu Pedesaan')</div>
            <div class="mt-1 text-muted" style="font-size: 0.72rem;">Demonstrasi akademik. Gunakan data sintetis saja. Bukan layanan medis nyata.</div>
        </div>
    </footer>
<script>
    window.sehatiClearSessionStorage = function () {
        Object.keys(sessionStorage).forEach(function (key) {
            if (key.startsWith('sehati_')) {
                sessionStorage.removeItem(key);
            }
        });
    };
    document.addEventListener('DOMContentLoaded', function () {
        const logoutForm = document.querySelector('form[action="{{ route('logout') }}"]');
        if (logoutForm) {
            logoutForm.addEventListener('submit', function () {
                window.sehatiClearSessionStorage();
            });
        }
        @guest
        window.sehatiClearSessionStorage();
        @endguest
    });
    </script>
    @stack('scripts')
</body>
</html>