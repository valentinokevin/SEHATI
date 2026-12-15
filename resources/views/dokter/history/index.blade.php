
{{-- REQ-D11: Riwayat Pasien --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.history-styles')

@php
    $isLocal = app()->environment('local');

    /*
     * Data sintetis khusus preview lokal.
     * Nantinya diganti dengan data dari backend.
     */

    $patients = $isLocal ? [

        [
            'id' => 'DEMO-RM-001',
            'name' => 'Pasien Demo A',
            'age' => '31 tahun',
            'gender' => 'Perempuan',
            'kiosk' => 'Kios Demo 01',
            'date' => now('Asia/Jakarta')->subDay()->toDateString(),
            'time' => '14:20',
            'ews' => 'Kuning',
            'status' => 'Selesai',
            'service' => 'Telemedicine',
            'note' => 'Contoh dokumentasi peninjauan dokter.',
            'action' => 'Simulasi konsultasi dan pencatatan arahan dokter.',
        ],

        [
            'id' => 'DEMO-RM-002',
            'name' => 'Pasien Demo B',
            'age' => '64 tahun',
            'gender' => 'Laki-laki',
            'kiosk' => 'Kios Demo 02',
            'date' => now('Asia/Jakarta')->toDateString(),
            'time' => '09:15',
            'ews' => 'Merah',
            'status' => 'Dalam Rujukan',
            'service' => 'Rujukan',
            'note' => 'Contoh kasus koordinasi rujukan darurat.',
            'action' => 'Simulasi koordinasi kader dan fasilitas kesehatan. Belum ada pengiriman ambulans atau penerimaan pasien yang terverifikasi.',
        ],

        [
            'id' => 'DEMO-RM-003',
            'name' => 'Pasien Demo C',
            'age' => '71 tahun',
            'gender' => 'Perempuan',
            'kiosk' => 'Kios Demo 03',
            'date' => now('Asia/Jakarta')->subDays(5)->toDateString(),
            'time' => '10:30',
            'ews' => 'Kuning',
            'status' => 'Selesai',
            'service' => 'Resep Digital',
            'note' => 'Contoh catatan pemeriksaan dan arahan dokter.',
            'action' => 'Dokumentasi resep digital simulasi. Tidak ada resep resmi yang diterbitkan.',
        ],

    ] : [];

    $history = collect($patients);

    $stats = [

        [
            'label' => 'TOTAL KASUS SELESAI',
            'value' => $isLocal
                ? $history->where('status', 'Selesai')->count()
                : '—',
            'unit' => 'Kasus',
            'icon' => 'patients',
        ],

        [
            'label' => 'TELEKONSULTASI',
            'value' => $isLocal
                ? $history->where('service', 'Telemedicine')->count()
                : '—',
            'unit' => 'Sesi',
            'icon' => 'video',
        ],

        [
            'label' => 'RESEP DIGITAL (DEMO)',
            'value' => $isLocal
                ? $history->where('service', 'Resep Digital')->count()
                : '—',
            'unit' => 'Resep',
            'icon' => 'prescription',
        ],

        [
            'label' => 'RUJUKAN',
            'value' => $isLocal
                ? $history->where('service', 'Rujukan')->count()
                : '—',
            'unit' => 'Kasus',
            'icon' => 'referral',
        ],

    ];
@endphp

<div class="doctor-dashboard doctor-review doctor-history"
     id="history-page">

    @include('dokter.partials.navbar')

    <div class="history-content">

        {{-- HEADER HALAMAN --}}
        <header class="history-header">

            <h1>
                Riwayat Pasien yang Pernah Ditangani (Simulasi)
            </h1>

            <p>
                Telusuri riwayat pemeriksaan, konsultasi,
                arahan dokter, resep digital, dan koordinasi rujukan.
            </p>

        </header>

        {{-- INFORMASI INTEGRASI --}}
        <div class="review-integration-note" role="status">
            Preview antarmuka. Seluruh contoh riwayat merupakan
            data sintetis dan bukan rekam medis pasien sebenarnya.
            Data belum terintegrasi dengan backend.
        </div>

        {{-- STATISTIK RIWAYAT --}}
        <section class="history-stat-grid"
                 aria-label="Statistik riwayat pelayanan">

            @foreach($stats as $stat)

                <article class="history-stat-card
                    {{ $stat['icon'] === 'referral'
                        ? 'history-stat-red'
                        : '' }}">

                    <div class="history-stat-icon">

                        <svg width="25"
                             height="25"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            @switch($stat['icon'])

                                @case('patients')

                                    <circle cx="12" cy="7" r="3"/>
                                    <path d="M6 21v-3a6 6 0 0 1 12 0v3"/>
                                    <path d="M4 10a3 3 0 0 0 0-6M20 4a3 3 0 0 1 0 6"/>
                                    <path d="M2 19v-2a4 4 0 0 1 3-4M22 19v-2a4 4 0 0 0-3-4"/>

                                    @break

                                @case('video')

                                    <rect x="2" y="5"
                                          width="14" height="14"
                                          rx="3"/>

                                    <path d="m16 10 6-4v12l-6-4"/>
                                    <path d="M9 8v8M5 12h8"/>

                                    @break

                                @case('prescription')

                                    <rect x="5" y="4"
                                          width="14" height="17"
                                          rx="2"/>

                                    <path d="M9 4V2h6v2M8 9h8M8 13h8M8 17h5"/>

                                    @break

                                @case('referral')

                                    <path d="M3 8h12v11H3z"/>
                                    <path d="M15 12h4l3 4v3h-7"/>
                                    <circle cx="7" cy="20" r="2"/>
                                    <circle cx="18" cy="20" r="2"/>
                                    <path d="M9 10v6M6 13h6"/>

                                    @break

                            @endswitch

                        </svg>

                    </div>

                    <div class="history-stat-body">

                        <span>{{ $stat['label'] }}</span>

                        <div class="history-stat-value">

                            <strong>{{ $stat['value'] }}</strong>

                            <small>{{ $stat['unit'] }}</small>

                        </div>

                    </div>

                </article>

            @endforeach

        </section>

        {{-- PENCARIAN DAN FILTER --}}
        <section class="history-search-card">

            <div class="history-search-box">

                <svg width="22"
                     height="22"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     aria-hidden="true">

                    <circle cx="11" cy="11" r="7"/>
                    <path d="m16 16 5 5"/>

                </svg>

                <label for="history-search"
                       class="visually-hidden">

                    Cari nama pasien atau ID rekam medis

                </label>

                <input
                    type="search"
                    id="history-search"
                    placeholder="Cari Nama Pasien atau ID Rekam Medis (Demo)"
                    @disabled(!$isLocal)>

            </div>

            <div class="history-filter-grid">

                {{-- Filter tanggal --}}
                <div class="history-filter-group">

                    <label for="history-date">
                        Tanggal Pemeriksaan
                    </label>

                    <input
                        type="date"
                        id="history-date"
                        class="form-control"
                        @disabled(!$isLocal)>

                </div>

                {{-- Filter EWS --}}
                <div class="history-filter-group">

                    <label for="history-ews">
                        Kategori EWS
                    </label>

                    <select
                        id="history-ews"
                        class="form-select"
                        @disabled(!$isLocal)>

                        <option value="">Semua Kategori</option>
                        <option value="Kuning">Kuning</option>
                        <option value="Merah">Merah</option>

                    </select>

                </div>

                {{-- Filter status --}}
                <div class="history-filter-group">

                    <label for="history-status">
                        Status Penanganan
                    </label>

                    <select
                        id="history-status"
                        class="form-select"
                        @disabled(!$isLocal)>

                        <option value="">Semua Status</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Dalam Rujukan">Dalam Rujukan</option>

                    </select>

                </div>

                {{-- Reset filter --}}
                <div class="history-filter-group history-reset-group">

                    <button
                        type="button"
                        id="history-reset"
                        class="review-btn review-btn-light"
                        @disabled(!$isLocal)>

                        Reset Filter

                    </button>

                </div>

            </div>

        </section>

        {{-- JUMLAH HASIL --}}
        <div class="history-list-header">

            <h2>Daftar Riwayat Pasien</h2>

            <span id="history-result-count"
                  role="status">

                {{ $isLocal
                    ? count($patients) . ' riwayat contoh'
                    : 'Data belum tersedia' }}

            </span>

        </div>

        {{-- DAFTAR RIWAYAT --}}
        <div class="history-patient-list">

            @foreach($patients as $patient)

                @php
                    $isRed = $patient['ews'] === 'Merah';
                @endphp

                <article
                    class="history-patient-card
                           {{ $isRed ? 'history-patient-red' : '' }}"
                    data-history-card
                    data-name="{{ $patient['name'] }}"
                    data-id="{{ $patient['id'] }}"
                    data-date="{{ $patient['date'] }}"
                    data-ews="{{ $patient['ews'] }}"
                    data-status="{{ $patient['status'] }}">

                    {{-- BAGIAN IDENTITAS --}}
                    <div class="history-patient-header">

                        <div class="history-identity">

                            {{-- Avatar pasien --}}
                            <div class="history-avatar">

                                <svg width="30"
                                     height="30"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.8"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    @if($isRed)

                                        <path d="M12 2v20M3.3 7l17.4 10M3.3 17 20.7 7"/>

                                    @else

                                        <circle cx="12" cy="6" r="4"/>
                                        <path d="M4 22v-3a8 8 0 0 1 16 0v3"/>

                                    @endif

                                </svg>

                                <span class="history-avatar-status"
                                      aria-hidden="true">

                                    {{ $isRed ? '!' : '✓' }}

                                </span>

                            </div>

                            {{-- Nama dan informasi pasien --}}
                            <div class="history-patient-info">

                                <div class="history-name-line">

                                    <h3>{{ $patient['name'] }}</h3>

                                    <span class="history-tag">

                                        {{ $patient['age'] }}
                                        •
                                        {{ $patient['gender'] }}

                                    </span>

                                    <span class="history-kiosk-tag">

                                        {{ $patient['kiosk'] }}

                                    </span>

                                </div>

                                <div class="history-patient-meta">

                                    <span>
                                        No. Rekam Medis:
                                        {{ $patient['id'] }}
                                    </span>

                                    <span aria-hidden="true">•</span>

                                    <span>
                                        EWS {{ $patient['ews'] }}
                                        (Demo)
                                    </span>

                                </div>

                                <div class="history-patient-date">

                                    <svg width="15"
                                         height="15"
                                         viewBox="0 0 24 24"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.8"
                                         aria-hidden="true">

                                        <circle cx="12" cy="12" r="9"/>
                                        <path d="M12 7v5l3 2"/>

                                    </svg>

                                    {{ \Illuminate\Support\Carbon::parse(
                                        $patient['date']
                                    )->locale('id')->translatedFormat('d F Y') }}

                                    • {{ $patient['time'] }} WIB

                                </div>

                            </div>

                        </div>

                        {{-- STATUS DAN TOMBOL --}}
                        <div class="history-patient-actions">

                            <span class="history-status-badge">

                                {{ $patient['status'] }}
                                ({{ $patient['service'] }})

                            </span>

                            @if($isRed)

                                <a
                                    href="{{ route('dokter.referral.edit') }}"
                                    class="history-detail-btn history-referral-btn">

                                    Lihat Status Rujukan (Demo)

                                </a>

                            @endif

                            <a
                                href="{{ route('dokter.history.show', [
                                    'preview' => $patient['id']
                                ]) }}"
                                class="history-detail-btn">

                                <svg width="18"
                                     height="18"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     aria-hidden="true">

                                    <rect x="4" y="3"
                                          width="14" height="18"
                                          rx="2"/>

                                    <path d="M8 7h6M8 11h6M8 15h4"/>
                                    <circle cx="17" cy="17" r="3"/>
                                    <path d="m19 19 3 3"/>

                                </svg>

                                Lihat Resume Medis

                            </a>

                        </div>

                    </div>

                    {{-- CATATAN DAN TINDAKAN --}}
                    <div class="history-record-summary">

                        <div class="history-medical-note">

                            <span>

                                {{ $isRed
                                    ? 'KOORDINASI DARURAT'
                                    : 'CATATAN DOKTER' }}

                            </span>

                            <strong>
                                {{ $patient['note'] }}
                            </strong>

                        </div>

                        <div class="history-treatment">

                            <span>TINDAKAN</span>

                            <p>
                                {{ $patient['action'] }}
                            </p>

                        </div>

                    </div>

                </article>

            @endforeach

        </div>

        {{-- EMPTY STATE --}}
        <div class="history-empty"
             id="history-empty"
             @if(count($patients) > 0) hidden @endif>

            <svg width="44"
                 height="44"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.4"
                 aria-hidden="true">

                <rect x="4" y="3"
                      width="16" height="18"
                      rx="3"/>

                <path d="M8 8h8M8 12h8M8 16h4"/>

            </svg>

            <h3>Riwayat Pasien Tidak Tersedia</h3>

            <p>

                @if($isLocal)

                    Tidak ada riwayat yang sesuai dengan
                    pencarian atau filter yang dipilih.

                @else

                    Data riwayat pasien belum terintegrasi.

                @endif

            </p>

        </div>

    </div>

    {{-- LOGO POJOK KIRI BAWAH --}}
    <div class="doctor-bottom-section review-bottom-section">

        <div class="doctor-bottom-brand">

            <img
                src="{{ asset('images/dokter/logo-sehati.png') }}"
                alt="Logo SEHATI"
                class="doctor-footer-logo">

        </div>

    </div>

</div>

{{-- INTERAKSI PENCARIAN DAN FILTER --}}
@if($isLocal)

<script>

(() => {

    const page = document.getElementById('history-page');

    const search = document.getElementById('history-search');

    const date = document.getElementById('history-date');

    const ews = document.getElementById('history-ews');

    const status = document.getElementById('history-status');

    const reset = document.getElementById('history-reset');

    const resultCount =
        document.getElementById('history-result-count');

    const emptyState =
        document.getElementById('history-empty');

    const cards =
        page.querySelectorAll('[data-history-card]');

    /*
     * PENCARIAN DAN FILTER RIWAYAT
     */

    function filterHistory() {

        const keyword =
            search.value.trim().toLowerCase();

        const selectedDate = date.value;

        const selectedEws = ews.value;

        const selectedStatus = status.value;

        let visibleCount = 0;

        cards.forEach(card => {

            const patientName =
                card.dataset.name.toLowerCase();

            const medicalId =
                card.dataset.id.toLowerCase();

            const matchesKeyword =
                patientName.includes(keyword) ||
                medicalId.includes(keyword);

            const matchesDate =
                !selectedDate ||
                card.dataset.date === selectedDate;

            const matchesEws =
                !selectedEws ||
                card.dataset.ews === selectedEws;

            const matchesStatus =
                !selectedStatus ||
                card.dataset.status === selectedStatus;

            const visible =
                matchesKeyword &&
                matchesDate &&
                matchesEws &&
                matchesStatus;

            card.hidden = !visible;

            if (visible) {

                visibleCount++;

            }

        });

        resultCount.textContent =
            visibleCount + ' riwayat contoh';

        emptyState.hidden =
            visibleCount !== 0;

    }

    /*
     * EVENT PENCARIAN
     */

    search.addEventListener('input', filterHistory);

    /*
     * EVENT FILTER
     */

    date.addEventListener('change', filterHistory);

    ews.addEventListener('change', filterHistory);

    status.addEventListener('change', filterHistory);

    /*
     * RESET FILTER
     */

    reset.addEventListener('click', () => {

        search.value = '';

        date.value = '';

        ews.value = '';

        status.value = '';

        filterHistory();

        search.focus();

    });

    filterHistory();

})();

</script>

@endif

@endsection
