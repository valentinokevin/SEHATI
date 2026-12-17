{{-- Rahmadevi: W12; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 960px;">
    {{-- Indikator Tahap --}}
    <div class="d-flex justify-content-end mb-2">
        <div class="d-inline-flex align-items-center gap-2">
            <span class="fw-bold text-uppercase" style="font-size: 0.7rem; color: #3A5653;">&#9745; Tahap Pemeriksaan 5/5</span>
            <div class="d-flex gap-1">
                @for($i = 0; $i < 5; $i++)
                    <span class="rounded-pill" style="width: 16px; height: 6px; background-color: #0B4F4A;"></span>
                @endfor
            </div>
        </div>
    </div>

    {{-- Header Pemrosesan Tengah --}}
    <div class="text-center mb-4">
        <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 104px; height: 104px; background: radial-gradient(circle, #E7F4F1 62%, #F3FAF8 100%); border: 1px solid #D5EAE5;">
            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center shadow-sm" style="width: 64px; height: 64px; color: #0B4F4A;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
            </div>
        </div>

        <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #E7F4F1; color: #0D655D; font-weight: 600;">
            &bull; PEMROSESAN EWS BERLANGSUNG
        </span>
        <h1 class="h2 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Menganalisis Hasil Pemeriksaan</h1>
        <p class="text-secondary small mx-auto mb-0" style="max-width: 500px;">
            SEHATI sedang memproses data kesehatan Anda untuk menentukan kategori skrining awal secara objektif, aman, dan terstandarisasi.
        </p>
    </div>

    {{-- Bar Komputasi Algoritma --}}
    <div class="bg-white rounded-4 p-4 mb-4 shadow-sm" style="border: 1px solid #E3ECEA;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <span class="fw-bold small" style="color: #0B4F4A;">&#8635; Proses Komputasi Algoritma</span>
            <span class="small fw-bold" style="color: #0D655D;">
                <span id="ewsPercentText">35%</span> &bull;
                <span id="ewsStageHint" class="fw-normal text-secondary">Memverifikasi batas fisiologis sensor...</span>
            </span>
        </div>
        <div class="progress" style="height: 8px; border-radius: 999px; background-color: #E7F4F1;">
            <div id="ewsProgressBar" class="progress-bar" style="width: 35%; background-color: #0B4F4A; transition: width 0.4s ease;"></div>
        </div>
    </div>

    {{-- 3 Kartu Tahapan Algoritma --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 26px; height: 26px; background-color: #0B4F4A; font-size: 0.78rem;">1</span>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">&#10003; Selesai</span>
                </div>
                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Validasi Kelengkapan Data</div>
                <p class="text-secondary mb-3" style="font-size: 0.74rem; line-height: 1.45;">
                    Memastikan seluruh input sensor antropometri dan tanda vital telah diterima utuh dan valid.
                </p>
                <div class="pt-2 border-top fw-semibold" style="font-size: 0.7rem; color: #0D655D;">&#10003; 6/6 Rekaman Data Sinkron</div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1.5px solid #0B4F4A;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 26px; height: 26px; background-color: #0B4F4A; font-size: 0.78rem;">2</span>
                    <span id="step2Badge" class="badge rounded-pill px-2 py-1" style="background-color: #0B4F4A; color: #FFFFFF; font-size: 0.68rem;">Sedang Diproses</span>
                </div>
                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Analisis Parameter Kesehatan</div>
                <p class="text-secondary mb-3" style="font-size: 0.74rem; line-height: 1.45;">
                    Menganalisis hasil tekanan darah, saturasi O2, denyut nadi, suhu, dan rasio massa tubuh.
                </p>
                <div class="pt-2 border-top fw-semibold" style="font-size: 0.7rem; color: #0D655D;">&#9889; Menghitung Skor Deviasi Vital</div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 26px; height: 26px; background-color: #0B4F4A; font-size: 0.78rem;">3</span>
                    <span id="step3Badge" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Menunggu</span>
                </div>
                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Penentuan Kategori EWS</div>
                <p class="text-secondary mb-3" style="font-size: 0.74rem; line-height: 1.45;">
                    Menyiapkan ringkasan skrining berdasarkan standar batas risiko klinis Posyandu terpadu.
                </p>
                <div class="pt-2 border-top fw-semibold" style="font-size: 0.7rem; color: #0D655D;">&#9745; Resume Triase Otomatis</div>
            </div>
        </div>
    </div>

    {{-- Strip Data Pemeriksaan Terhubung --}}
    <div class="bg-white rounded-4 p-4 mb-3" style="border: 1px solid #E3ECEA;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold small" style="color: #0B4F4A;">&#128203; Data Pemeriksaan Terhubung</span>
            <span class="text-secondary" style="font-size: 0.72rem;">Posyandu Flamboyan 04 &bull; Kios #01</span>
        </div>
        <div class="row g-2">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #EEF7F5;">
                    <div class="text-muted" style="font-size: 0.68rem;">Nama Pasien</div>
                    <div class="fw-bold small" style="color: #0B4F4A;">Siti Aminah</div>
                    <div class="text-secondary" style="font-size: 0.68rem;">58 Tahun (Lansia)</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #EEF7F5;">
                    <div class="text-muted" style="font-size: 0.68rem;">ID Pemeriksaan</div>
                    <div class="fw-bold small font-monospace" style="color: #0B4F4A;">RES-20261008-01</div>
                    <div class="text-secondary font-monospace" style="font-size: 0.68rem;">NIK: 3204************</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #EEF7F5;">
                    <div class="text-muted" style="font-size: 0.68rem;">Parameter Terukur</div>
                    <div class="fw-bold small" style="color: #0B4F4A;">6 dari 6</div>
                    <div style="font-size: 0.68rem; color: #0D655D;">Lengkap &amp; Terkalibrasi</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #EEF7F5;">
                    <div class="text-muted" style="font-size: 0.68rem;">Status Validasi</div>
                    <div class="fw-bold small" style="color: #0D655D;">&#10003; Terverifikasi</div>
                    <div class="text-secondary" style="font-size: 0.68rem;">Otomatis oleh Sistem</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Catatan Penting Skrining EWS --}}
    <div class="p-3 p-md-4 rounded-4 mb-4 d-flex align-items-start gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; color: #0D655D;">&#128737;</div>
        <div>
            <div class="fw-bold small mb-1" style="color: #0B4F4A;">Informasi Penting Skrining EWS</div>
            <p class="small mb-0" style="color: #36524F; line-height: 1.5;">
                Early Warning System (EWS) merupakan instrumen skrining awal untuk membantu deteksi cepat kondisi fisiologis. Hasil evaluasi ini bukan diagnosis medis definitif dan dirancang untuk memandu tindak lanjut kader serta tenaga medis Posyandu/Puskesmas.
            </p>
        </div>
    </div>

    {{-- Satu Tombol Otomatis Sesuai Hasil Pengukuran --}}
    <div class="text-center">
        <div id="autoRedirectText" class="small text-secondary mb-3">&bull;&bull;&bull; Sistem akan mengarahkan Anda ke layar resume hasil secara otomatis setelah proses selesai...</div>
        <a id="goToResultBtn" href="{{ route('warga.ews.result') }}" class="btn sehati-btn-primary px-5 py-3 rounded-pill">
            Lihat Hasil Skrining EWS &rarr;
        </a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const level = sessionStorage.getItem('sehati_ews_level') || 'kuning';
    const baseResultUrl = "{{ route('warga.ews.result') }}";
    const targetUrl = `${baseResultUrl}?level=${encodeURIComponent(level)}`;

    const labelMap = {
        hijau: 'Lihat Hasil Skrining EWS (Kategori Hijau) →',
        kuning: 'Lihat Hasil Skrining EWS (Kategori Kuning) →',
        merah: 'Lihat Hasil Skrining EWS (Kategori Merah) →'
    };

    const resultBtn = document.getElementById('goToResultBtn');
    resultBtn.href = targetUrl;
    resultBtn.textContent = labelMap[level] || labelMap.kuning;

    const bar = document.getElementById('ewsProgressBar');
    const pct = document.getElementById('ewsPercentText');
    const hint = document.getElementById('ewsStageHint');
    const step2Badge = document.getElementById('step2Badge');
    const step3Badge = document.getElementById('step3Badge');

    setTimeout(() => {
        bar.style.width = '75%';
        pct.textContent = '75%';
        hint.textContent = 'Mengkalkulasi kategori triase EWS...';
        step2Badge.textContent = '✓ Selesai';
        step3Badge.textContent = 'Sedang Diproses';
        step3Badge.style.backgroundColor = '#0B4F4A';
        step3Badge.style.color = '#FFFFFF';
    }, 800);

    setTimeout(() => {
        bar.style.width = '100%';
        pct.textContent = '100%';
        hint.textContent = 'Analisis selesai! Mengalihkan ke hasil skrining...';
        step3Badge.textContent = '✓ Selesai';
    }, 1700);

    setTimeout(() => {
        window.location.href = targetUrl;
    }, 2400);
});
</script>
@endpush
@endsection