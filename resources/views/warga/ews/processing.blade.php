{{-- Rahmadevi: W12; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div data-ews-screen class="mx-auto w-100" style="max-width: 960px;">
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
                <span id="ewsPercentText" data-ews-revision></span> &bull;
                <span id="ewsStageHint" class="fw-normal text-secondary" data-ews-description role="status">Memuat hasil pemeriksaan…</span>
            </span>
        </div>
        <div class="progress" style="height: 8px; border-radius: 999px; background-color: #E7F4F1;">
            <div id="ewsProgressBar" data-ews-progress class="progress-bar" style="width: 0%; background-color: #0B4F4A; transition: width 0.4s ease;"></div>
        </div>
    </div>

    {{-- 3 Kartu Tahapan Algoritma --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 26px; height: 26px; background-color: #0B4F4A; font-size: 0.78rem;">1</span>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Menunggu data</span>
                </div>
                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Validasi Kelengkapan Data</div>
                <p class="text-secondary mb-3" style="font-size: 0.74rem; line-height: 1.45;">
                    Memastikan seluruh input sensor antropometri dan tanda vital telah diterima utuh dan valid.
                </p>
                <div class="pt-2 border-top fw-semibold" style="font-size: 0.7rem; color: #0D655D;"><span data-ews-summary>Menunggu data</span></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1.5px solid #0B4F4A;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 26px; height: 26px; background-color: #0B4F4A; font-size: 0.78rem;">2</span>
                    <span id="step2Badge" class="badge rounded-pill px-2 py-1" style="background-color: #0B4F4A; color: #FFFFFF; font-size: 0.68rem;" data-ews-completeness>Menunggu</span>
                </div>
                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Analisis Parameter Kesehatan</div>
                <p class="text-secondary mb-3" style="font-size: 0.74rem; line-height: 1.45;">
                    Menganalisis hasil tekanan darah, saturasi O2, denyut nadi, suhu, dan rasio massa tubuh.
                </p>
                <div class="pt-2 border-top fw-semibold" style="font-size: 0.7rem; color: #0D655D;">&#9889; Membaca hasil penilaian dari sistem</div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 26px; height: 26px; background-color: #0B4F4A; font-size: 0.78rem;">3</span>
                    <span id="step3Badge" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;" data-ews-title>Menunggu</span>
                </div>
                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Penentuan Kategori EWS</div>
                <p class="text-secondary mb-3" style="font-size: 0.74rem; line-height: 1.45;">
                    Menyiapkan ringkasan skrining berdasarkan data dan aturan simulasi SEHATI.
                </p>
                <div class="pt-2 border-top fw-semibold" style="font-size: 0.7rem; color: #0D655D;">&#9745; Resume Triase Otomatis</div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-4 px-4 py-3 mb-4 border d-flex flex-wrap gap-3">
        <span class="fw-bold">Pemeriksaan aktif</span><span data-visit-label class="text-secondary font-monospace"></span>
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
        <div id="autoRedirectText" class="small text-secondary mb-3">Lanjutkan saat penilaian tersedia.</div>
        <a id="goToResultBtn" data-ews-result-link hidden href="{{ route('warga.ews.result') }}" class="btn sehati-btn-primary px-5 py-3 rounded-pill">
            Lihat Hasil Skrining EWS &rarr;
        </a>
    </div>
</div>
@endsection
