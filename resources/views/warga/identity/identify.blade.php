{{-- Rahmadevi: W03; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Banner Header Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; background-color: #6B8B86; color: #FFFFFF;">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
            </div>
            <div>
                <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                    &bull; Registrasi Warga
                </span>
                <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Selamat Datang di Kios SEHATI</h1>
                <p class="mb-0 small" style="color: #4A6663;">Pemeriksaan kesehatan rutin warga desa dengan mudah dan nyaman, didampingi kader Posyandu.</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="bg-white rounded-3 px-3 py-2 d-flex align-items-center gap-2 border" style="border-color: #D5EAE5 !important;">
                <div class="rounded-2 p-2" style="background-color: #E7F4F1; color: #0D655D;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>
                <div>
                    <div class="text-uppercase fw-bold" style="font-size: 0.62rem; color: #647C79;">Jadwal Hari Ini</div>
                    <div class="fw-bold small" style="color: #0B4F4A;">Kamis, 08 Oktober 2026</div>
                </div>
            </div>
            <div class="d-none d-md-block">
                <x-sehati-logo :height="84" />
            </div>
        </div>
    </div>

    <div class="row g-4 align-items-stretch">
        {{-- Kolom Kiri: Identifikasi Warga + Keypad --}}
        <div class="col-lg-7">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
                <h2 class="h4 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Identifikasi Warga</h2>
                <p class="small mb-3" style="color: #5C726F; max-width: 260px;">Pilih metode atau ketikkan Nomor Induk Kependudukan</p>

                <div class="p-3 rounded-3 mb-3" style="background-color: #EEF7F5; border: 1px solid #D5EAE5;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-uppercase" style="font-size: 0.68rem; color: #5C726F; letter-spacing: 0.04em;">Nomor Induk Kependudukan (16 Digit)</span>
                        <span id="nikCounterBadge" class="badge rounded-pill px-2 py-1" style="background-color: #FFFFFF; color: #0D655D; font-size: 0.68rem;">16 / 16 Digit Terisi</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0B4F4A" stroke-width="2">
                                <rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><line x1="13" y1="10" x2="19" y2="10"/><line x1="13" y1="14" x2="17" y2="14"/>
                            </svg>
                            <span id="nikDisplay" class="fw-bold" style="font-size: clamp(1.15rem, 2.2vw, 1.55rem); color: #0B4F4A; letter-spacing: 0.05em;">
                                3201 1458 0266 0003
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Keypad Layar Sentuh --}}
                <div class="mx-auto" style="max-width: 420px;">
                    <div class="row g-2 text-center">
                        @foreach([1,2,3,4,5,6,7,8,9] as $num)
                            <div class="col-4">
                                <button type="button" class="btn w-100 py-3 fw-bold fs-4 rounded-3 nik-key" data-digit="{{ $num }}" style="background-color: #E7F4F1; color: #0B4F4A; border: none;">
                                    {{ $num }}
                                </button>
                            </div>
                        @endforeach
                        <div class="col-4">
                            <button type="button" id="nikResetBtn" class="btn w-100 py-3 fw-semibold rounded-3" style="background-color: #EEF5F3; color: #3A5653; border: none; font-size: 0.9rem;">
                                Reset
                            </button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn w-100 py-3 fw-bold fs-4 rounded-3 nik-key" data-digit="0" style="background-color: #E7F4F1; color: #0B4F4A; border: none;">
                                0
                            </button>
                        </div>
                        <div class="col-4">
                            <button type="button" id="nikBackspaceBtn" class="btn w-100 py-3 fw-bold fs-5 rounded-3" style="background-color: #E7F4F1; color: #0B4F4A; border: none;" aria-label="Hapus digit">
                                &#9003;
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Kartu Warga Terverifikasi --}}
        <div class="col-lg-5">
            <div class="bg-white rounded-4 p-4 d-flex flex-column justify-content-between" style="border: 1px solid #E3ECEA; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
                <div>
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                        <span class="fw-bold text-uppercase font-serif-sehati" style="font-size: 0.72rem; color: #0D655D;">&bull; Kartu Warga Terverifikasi</span>
                        <span id="statusDukcapilBadge" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.7rem;">&#10003; BPJS Aktif</span>
                    </div>

                    <div id="wargaFoundCard">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="position-relative">
                                <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold text-white fs-4" style="width: 62px; height: 62px; background: linear-gradient(135deg, #0D655D, #2CA596);">
                                    SA
                                </div>
                                <span class="position-absolute bottom-0 end-0 translate-middle-y rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 20px; height: 20px; background-color: #0D655D; font-size: 0.65rem; border: 2px solid #fff;">&#10003;</span>
                            </div>
                            <div>
                                <h3 class="h5 fw-bold mb-0" style="color: #0B4F4A;">Siti Aminah</h3>
                                <div class="small" style="color: #5C726F;">58 Tahun &bull; Perempuan</div>
                                <div class="small" style="color: #5C726F;">Dusun Citarum RT 02 / RW 04</div>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="p-3 rounded-3 h-100" style="background-color: #EEF7F5;">
                                    <div class="text-muted" style="font-size: 0.72rem;">Riwayat Terakhir</div>
                                    <div class="fw-bold small text-dark">19 Sep 2024</div>
                                    <div style="color: #0D655D; font-size: 0.72rem;">Tekanan Darah: 125/82</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 h-100" style="background-color: #EEF7F5;">
                                    <div class="text-muted" style="font-size: 0.72rem;">Status Kader</div>
                                    <div class="fw-bold small text-dark">Kelompok Dewasa</div>
                                    <div style="color: #0D655D; font-size: 0.72rem;">Pemantauan Rutin</div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #647C79;">Catatan Medis</div>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background-color: #FDECEA; color: #B42318; font-size: 0.72rem;">&#9888; Alergi: Penisilin</span>
                                <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.72rem;">Rutin Amlodipine 5mg</span>
                            </div>
                        </div>
                    </div>

                    <div id="wargaIncompleteHint" class="alert alert-light border small d-none">
                        Lengkapi <strong>16 digit NIK</strong> untuk menarik profil dari database SEHATI &amp; Dukcapil.
                    </div>
                </div>

                <a id="lanjutProfilBtn" href="{{ route('warga.profile.confirm') }}" class="btn sehati-btn-primary w-100 py-3">
                    Lanjut ke Konfirmasi Profil
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    let nikValue = '3201145802660003';
    const nikDisplay = document.getElementById('nikDisplay');
    const nikCounterBadge = document.getElementById('nikCounterBadge');
    const wargaFoundCard = document.getElementById('wargaFoundCard');
    const wargaIncompleteHint = document.getElementById('wargaIncompleteHint');
    const statusBadge = document.getElementById('statusDukcapilBadge');
    const lanjutBtn = document.getElementById('lanjutProfilBtn');

    function renderNik() {
        nikDisplay.textContent = nikValue.replace(/(.{4})/g, '$1 ').trim() || '---- ---- ---- ----';
        nikCounterBadge.textContent = `${nikValue.length} / 16 Digit Terisi`;

        if (nikValue.length === 16) {
            wargaFoundCard.classList.remove('d-none');
            wargaIncompleteHint.classList.add('d-none');
            statusBadge.textContent = '✓ BPJS Aktif';
            statusBadge.style.backgroundColor = '#E7F4F1';
            statusBadge.style.color = '#0D655D';
            lanjutBtn.classList.remove('disabled');
        } else {
            wargaFoundCard.classList.add('d-none');
            wargaIncompleteHint.classList.remove('d-none');
            statusBadge.textContent = 'Menunggu 16 Digit';
            statusBadge.style.backgroundColor = '#FFF4E5';
            statusBadge.style.color = '#B54708';
            lanjutBtn.classList.add('disabled');
        }
    }

    document.querySelectorAll('.nik-key').forEach(btn => {
        btn.addEventListener('click', () => {
            if (nikValue.length < 16) {
                nikValue += btn.dataset.digit;
                renderNik();
            }
        });
    });

    document.getElementById('nikResetBtn').addEventListener('click', () => {
        nikValue = '';
        renderNik();
    });

    document.getElementById('nikBackspaceBtn').addEventListener('click', () => {
        nikValue = nikValue.slice(0, -1);
        renderNik();
    });

    renderNik();
});
</script>
@endpush
@endsection