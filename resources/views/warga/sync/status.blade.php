{{-- Rahmadevi: W21; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 720px;">
    <div class="bg-white rounded-4 p-4 p-md-5 shadow-sm" style="border: 1px solid #DCEBE8;">
        {{-- Header Modal/Kartu --}}
        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #E7F4F1; color: #0D655D;">
                    &#128451;
                </div>
                <div>
                    <h1 class="h5 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Status Penyimpanan &amp; Pengiriman</h1>
                    <p class="small text-secondary mb-0">Pantau status penyimpanan lokal dan pengiriman data pemeriksaan kesehatan Anda.</p>
                </div>
            </div>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('warga.ews.result') }}" class="btn btn-sm text-secondary fs-5 p-1" style="min-height:auto;" aria-label="Tutup">&times;</a>
        </div>

        {{-- 4 Tab Switcher Status Sinkronisasi (Persis Mockup W21) --}}
        <div class="p-1 rounded-3 mb-4 d-grid" style="grid-template-columns: repeat(4, 1fr); gap: 4px; background-color: #F2F7F6;">
            <button type="button" class="btn btn-sm fw-semibold sync-tab-btn" data-state="lokal" style="font-size: 0.72rem; min-height: auto;">A: Tersimpan Lokal</button>
            <button type="button" class="btn btn-sm fw-semibold sync-tab-btn active" data-state="menunggu" style="font-size: 0.72rem; min-height: auto;">B: Menunggu Sinkron (Default)</button>
            <button type="button" class="btn btn-sm fw-semibold sync-tab-btn" data-state="diterima" style="font-size: 0.72rem; min-height: auto;">C: Diterima Server</button>
            <button type="button" class="btn btn-sm fw-semibold sync-tab-btn" data-state="gagal" style="font-size: 0.72rem; min-height: auto;">D: Gagal Kirim</button>
        </div>

        {{-- Identitas Pemeriksaan --}}
        <div class="p-3 rounded-3 mb-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-uppercase fw-bold" style="font-size: 0.66rem; color: #5C6F6D;">Identitas Pemeriksaan</span>
                <span class="badge rounded-2 font-monospace" style="background-color: #E7F4F1; color: #0B4F4A;">RES-20261008-01</span>
            </div>
            <div class="row g-2 small">
                <div class="col-6">
                    <div class="text-muted" style="font-size: 0.68rem;">Nama Pasien:</div>
                    <div class="fw-bold" style="color: #0B4F4A;">Siti Aminah <span class="fw-normal text-secondary">(58 Tahun)</span></div>
                    <div class="text-muted mt-1" style="font-size: 0.68rem;">Unit Kios:</div>
                </div>
                <div class="col-6 text-end">
                    <div class="text-muted" style="font-size: 0.68rem;">Waktu Pemeriksaan:</div>
                    <div class="fw-bold" style="color: #0B4F4A;">08 Okt 2026, 09:24 WIB</div>
                    <div class="fw-semibold mt-1" style="font-size: 0.72rem; color: #0B4F4A;">Kios Anjungan III (Kec. Citarum)</div>
                </div>
            </div>
        </div>

        {{-- 2 Kartu Status: Penyimpanan Lokal vs Sinkronisasi Cloud --}}
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100" style="background-color: #F4FAF9; border: 1px solid #C6E2DC;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small" style="color: #0B4F4A;">Penyimpanan Lokal Kios</span>
                        <span class="badge rounded-pill px-2 py-1" style="background-color: #D1FADF; color: #027A48; font-size: 0.65rem;">&#10003; Tersimpan Aman</span>
                    </div>
                    <p class="text-secondary mb-0" style="font-size: 0.72rem;">Penyimpanan lokal terenkripsi pada unit kios.</p>
                </div>
            </div>

            <div class="col-md-6">
                <div id="cloudStatusCard" class="p-3 rounded-3 h-100" style="background-color: #FEF7E6; border: 1px solid #F5D08A;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small" style="color: #0B4F4A;">Sinkronisasi Cloud / Server</span>
                        <span id="cloudStatusBadge" class="badge rounded-pill px-2 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.65rem;">&bull; Menunggu Antrean</span>
                    </div>
                    <p id="cloudStatusDesc" class="text-secondary mb-0" style="font-size: 0.72rem;">Menunggu sambungan server stabil untuk pengiriman data rujukan.</p>
                </div>
            </div>
        </div>

        {{-- Riwayat & Alur Sinkronisasi --}}
        <div class="p-3 rounded-3 mb-3" style="border: 1px solid #E3ECEA;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-bold small" style="color: #0B4F4A;">Riwayat &amp; Alur Sinkronisasi</span>
                <span class="fw-semibold" style="font-size: 0.7rem; color: #0D655D;">Posyandu Digital Network</span>
            </div>

            <div class="d-flex flex-column gap-3 small">
                <div class="d-flex align-items-start gap-2">
                    <span class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0 mt-1" style="width: 20px; height: 20px; background-color: #0D655D; font-size: 0.65rem;">&#10003;</span>
                    <div>
                        <div class="fw-bold" style="color: #0B4F4A;">Tahap 1: Data Diterima dari Sensor Telemedisin</div>
                        <div class="text-secondary" style="font-size: 0.72rem;">Sensor selesai membaca tensi, SpO2, suhu, denyut jantung (6 parameter).</div>
                    </div>
                </div>

                <div class="d-flex align-items-start gap-2">
                    <span class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0 mt-1" style="width: 20px; height: 20px; background-color: #0D655D; font-size: 0.65rem;">&#10003;</span>
                    <div>
                        <div class="fw-bold" style="color: #0B4F4A;">Tahap 2: Tersimpan di Memori Lokal Kiosk</div>
                        <div class="text-secondary" style="font-size: 0.72rem;">Tersimpan aman pada database lokal perangkat SEHATI.</div>
                    </div>
                </div>

                <div class="d-flex align-items-start gap-2">
                    <span id="stage3Icon" class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0 mt-1" style="width: 20px; height: 20px; background-color: #D97706; font-size: 0.65rem;">&#8635;</span>
                    <div>
                        <div class="fw-bold" style="color: #0B4F4A;">Tahap 3: Sinkronisasi Cloud / SIMPUS Puskesmas</div>
                        <div id="stage3Desc" class="text-secondary" style="font-size: 0.72rem;">Sedang menjadwalkan pengiriman data ke server sistem kesehatan mitra.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Status Konektivitas Jaringan & Jaminan Keamanan --}}
        <div class="p-3 rounded-3 mb-4" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom small">
                <div>
                    <div class="fw-bold" style="color: #0B4F4A;">&#9889; Status Konektivitas Jaringan:</div>
                    <div class="text-secondary" style="font-size: 0.72rem;">Server Sistem Kesehatan Mitra:</div>
                </div>
                <div class="text-end">
                    <span id="networkStatusBadge" class="badge rounded-pill px-2 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.66rem;">Koneksi Internet Terbatas</span>
                    <div id="networkSubText" class="fw-semibold mt-1" style="font-size: 0.72rem; color: #0B4F4A;">Dalam Antrean Transmisi Otomatis</div>
                </div>
            </div>
            <div class="small text-secondary" style="font-size: 0.72rem;">
                &#128737; <strong>Jaminan Keamanan:</strong> Data fisik Anda tidak akan hilang. Unit kiosk akan otomatis mengunggah riwayat lengkap begitu sinyal stabil tanpa perlu periksa ulang.
            </div>
        </div>

        {{-- Footer Tombol Aksi --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-secondary font-monospace" style="font-size: 0.72rem;">ID Kios: <strong>SEHATI-SKM-03</strong></span>

            <div class="d-flex flex-wrap gap-2">
                <button type="button" id="retrySyncBtn" class="btn sehati-btn-soft px-3 py-2 rounded-3 small">
                    &#8635; Coba Sinkronisasi Ulang
                </button>
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('warga.ews.result') }}" class="btn sehati-btn-primary px-4 py-2 rounded-3 small">
                    &lsaquo; Kembali ke Halaman Asal
                </a>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .sync-tab-btn {
        color: #4A6663;
        background: transparent;
        border: none;
        border-radius: 8px;
    }
    .sync-tab-btn.active {
        background-color: #FFFFFF !important;
        color: #0B4F4A !important;
        box-shadow: 0 2px 6px rgba(11, 79, 74, 0.08);
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const states = {
        lokal: {
            cardBg: '#F4FAF9', cardBorder: '#C6E2DC',
            badgeText: '• Mode Offline Lokal', badgeBg: '#E7F4F1', badgeColor: '#0D655D',
            desc: 'Data tersimpan aman di penyimpanan lokal kiosk. Pengiriman cloud belum dijalankan.',
            s3Bg: '#64748B', s3Char: '•', s3Desc: 'Menunggu koneksi jaringan aktif untuk memulai unggahan ke SIMPUS.',
            netBadge: 'Offline / Lokal Kios', netBg: '#E2E8F0', netColor: '#334155',
            netSub: 'Tersimpan di Cache Lokal Terenkripsi'
        },
        menunggu: {
            cardBg: '#FEF7E6', cardBorder: '#F5D08A',
            badgeText: '• Menunggu Antrean', badgeBg: '#FEF0C7', badgeColor: '#B54708',
            desc: 'Menunggu sambungan server stabil untuk pengiriman data rujukan.',
            s3Bg: '#D97706', s3Char: '↻', s3Desc: 'Sedang menjadwalkan pengiriman data ke server sistem kesehatan mitra.',
            netBadge: 'Koneksi Internet Terbatas', netBg: '#FEF0C7', netColor: '#B54708',
            netSub: 'Dalam Antrean Transmisi Otomatis'
        },
        diterima: {
            cardBg: '#E7F4F1', cardBorder: '#9ECAC3',
            badgeText: '✓ Diterima Server RME', badgeBg: '#D1FADF', badgeColor: '#027A48',
            desc: 'Seluruh paket rekam medis elektronik berhasil diterima server Puskesmas & SATUSEHAT.',
            s3Bg: '#0D655D', s3Char: '✓', s3Desc: 'Terkirim & terverifikasi pada server SIMPUS Puskesmas (09:25 WIB).',
            netBadge: 'Terhubung Stabil (4G/Wi-Fi)', netBg: '#D1FADF', netColor: '#027A48',
            netSub: 'Sinkronisasi Selesai 100%'
        },
        gagal: {
            cardBg: '#FCEEEE', cardBorder: '#F3B4B4',
            badgeText: '✕ Gagal Kirim (Timeout)', badgeBg: '#FEE4E2', badgeColor: '#B42318',
            desc: 'Gangguan jaringan sementara saat mengirim ke server pusat. Data lokal tetap aman.',
            s3Bg: '#B42318', s3Char: '!', s3Desc: 'Percobaan transmisi tertunda akibat gangguan sinyal. Klik "Coba Sinkronisasi Ulang".',
            netBadge: 'Gangguan Sinyal Pusat', netBg: '#FEE4E2', netColor: '#B42318',
            netSub: 'Menunggu Percobaan Ulang'
        }
    };

    function applySyncState(key) {
        const s = states[key] || states.menunggu;
        const card = document.getElementById('cloudStatusCard');
        card.style.backgroundColor = s.cardBg;
        card.style.borderColor = s.cardBorder;

        const badge = document.getElementById('cloudStatusBadge');
        badge.textContent = s.badgeText;
        badge.style.backgroundColor = s.badgeBg;
        badge.style.color = s.badgeColor;

        document.getElementById('cloudStatusDesc').textContent = s.desc;

        const s3Icon = document.getElementById('stage3Icon');
        s3Icon.style.backgroundColor = s.s3Bg;
        s3Icon.textContent = s.s3Char;
        document.getElementById('stage3Desc').textContent = s.s3Desc;

        const netBadge = document.getElementById('networkStatusBadge');
        netBadge.textContent = s.netBadge;
        netBadge.style.backgroundColor = s.netBg;
        netBadge.style.color = s.netColor;
        document.getElementById('networkSubText').textContent = s.netSub;

        document.querySelectorAll('.sync-tab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.state === key);
        });
    }

    document.querySelectorAll('.sync-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => applySyncState(btn.dataset.state));
    });

    document.getElementById('retrySyncBtn').addEventListener('click', function () {
        const orig = this.innerHTML;
        this.innerHTML = '&#8635; Menyinkronkan...';
        setTimeout(() => {
            applySyncState('diterima');
            this.innerHTML = orig;
        }, 700);
    });

    applySyncState('menunggu');
});
</script>
@endpush
@endsection