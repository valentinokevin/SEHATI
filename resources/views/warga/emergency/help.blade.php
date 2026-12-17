{{-- Rahmadevi: W20; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div data-assistance class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Indikator Tahap --}}
    <div class="d-flex justify-content-end mb-2">
        <div class="d-inline-flex align-items-center gap-2">
            <span class="fw-bold text-uppercase" style="font-size: 0.68rem; color: #3A5653;">Tahap Pemeriksaan 5/5</span>
            <div class="d-flex gap-1">
                @for ($i = 0; $i < 5; $i++)
                    <span class="rounded-pill" style="width: 16px; height: 6px; background-color: #0B4F4A;"></span>
                @endfor
            </div>
        </div>
    </div>

    {{-- Banner Peringatan Merah --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #FCEEEE; border: 1.5px solid #F3B4B4;">
        <div class="d-flex align-items-start gap-3">
            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-white fw-bold fs-4" style="width: 54px; height: 54px; background-color: #991B1B;">
                &#9650;
            </div>
            <div>
                <div class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #991B1B;">
                    SIMULASI PERINGATAN KESEHATAN &bull; RESPON SEGERA &bull; Mode Demonstrasi
                </div>
                <h1 class="h2 fw-bold font-serif-sehati mb-2" style="color: #7F1D1D;">Bantuan Segera</h1>
                <p class="small mb-2" style="color: #4A2323; max-width: 510px; line-height: 1.5;">
                    Minta bantuan langsung kepada petugas kios. Petunjuk ini tetap tersedia saat halaman sudah terbuka dan koneksi terputus.
                </p>
                <div class="fw-semibold" style="font-size: 0.72rem; color: #991B1B;">
                    &#33; Mode Simulasi Akademik: Fitur panggilan darurat pada layar ini adalah simulasi antarmuka (tidak terhubung ke layanan gawat darurat nyata).
                </div>
            </div>
        </div>

        <div class="text-md-end ms-auto">
            <span id="emergencyLevelBadge" class="badge rounded-pill px-4 py-2 fw-bold d-inline-block mb-1" style="background-color: #991B1B; color: #FFFFFF; font-size: 0.78rem;">
                &#10033; BANTUAN KIOS · SIMULASI
            </span>
            <div class="small fw-semibold" style="color: #7F1D1D; font-size: 0.72rem;">Simulasi Protokol Kegawatdaruratan</div>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri (7 Kolom) --}}
        <div class="col-lg-7 d-flex flex-column gap-3">
            {{-- Kartu Informasi Warga & Identitas Kiosk --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <span class="fw-bold small" style="color: #0B4F4A;">&#128100; Informasi Warga &amp; Identitas Kiosk</span>
                    <span class="badge rounded-pill px-3 py-1" style="background-color: #FEF3C7; color: #92400E; font-size: 0.68rem;">&#9679; Data Sintetis Simulasi</span>
                </div>

                <p>Minta bantuan langsung kepada petugas kios di sekitar Anda.</p>
            </div>

            {{-- Kartu Informasi Temuan Skrining (Triage EWS) --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <span class="fw-bold small" style="color: #991B1B;">&#128200; Informasi Temuan Skrining (Simulasi Triage EWS)</span>
                    <span id="emergencySeverityBadge" class="badge rounded-pill px-3 py-1" style="background-color: #991B1B; color: #FFFFFF; font-size: 0.68rem;">Simulasi</span>
                </div>

                <p data-assistance-evidence>Hasil pemeriksaan belum tersedia.</p>
                <div class="p-3 rounded-3 small" style="background-color: #F4FAF9; color: #4A6663; font-size: 0.72rem;">
                    &#9432; Parameter pemicu dihitung oleh simulasi modul telemetri SEHATI berdasarkan aturan Early Warning System (EWS). Ini merupakan simulasi indikator bahaya dini, bukan diagnosis definitif dokter.
                </div>
            </div>

            {{-- Kartu Protokol Tindakan yang Wajib Dilakukan --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <h2 class="h6 fw-bold font-serif-sehati mb-3" style="color: #0B4F4A;">&#9776; Protokol Tindakan yang Wajib Dilakukan</h2>
                <div class="d-flex flex-column gap-2">
                    <div class="p-3 rounded-3 d-flex align-items-start gap-3 small" style="background-color: #E7F4F1; color: #163E3A;">
                        <span class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0" style="width: 24px; height: 24px; background-color: #0B4F4A; font-size: 0.75rem;">1</span>
                        <span>Hubungi petugas kios secara langsung tanpa menunggu konfirmasi digital.</span>
                    </div>
                    <div class="p-3 rounded-3 d-flex align-items-start gap-3 small" style="background-color: #E7F4F1; color: #163E3A;">
                        <span class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0" style="width: 24px; height: 24px; background-color: #0B4F4A; font-size: 0.75rem;">2</span>
                        <span>Jika pemeriksaan aktif tersedia, Anda juga dapat mencatat permintaan bantuan pada halaman ini.</span>
                    </div>
                    <div class="p-3 rounded-3 d-flex align-items-start gap-3 small" style="background-color: #E7F4F1; color: #163E3A;">
                        <span class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0" style="width: 24px; height: 24px; background-color: #0B4F4A; font-size: 0.75rem;">3</span>
                        <span>Ikuti arahan petugas di lokasi. Permintaan digital hanya dicatat di kios simulasi.</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (5 Kolom): Simulasi Hubungi Pendamping Kader & Rujukan --}}
        <div class="col-lg-5 d-flex flex-column gap-3">
            <div class="rounded-4 p-4" style="background-color: #E7F4F1; border: 1.5px solid #B5D5CE;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="rounded-3 bg-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; color: #0B4F4A;">&#127973;</div>
                    <span class="badge rounded-pill px-3 py-1" style="background-color: #FEF3C7; color: #92400E; font-size: 0.7rem;">&bull; Simulasi Panggilan Kader</span>
                </div>

                <h2 class="h5 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Hubungi Pendamping Kader (Simulasi)</h2>
                <p class="small mb-3" style="color: #36524F; line-height: 1.5;">
                    Permintaan yang tercatat dapat dilihat oleh kader yang ditugaskan pada kios ini.
                </p>

                <p data-assistance-status role="status" aria-live="polite">Minta bantuan langsung kepada petugas kios.</p>
                <button type="button" data-assistance-send class="btn sehati-btn-primary w-100 py-3 rounded-3 mb-2">Minta bantuan kader</button>
                <button type="button" data-assistance-refresh class="btn sehati-btn-soft">Periksa status</button>
            </div>
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <h2 class="h6 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Koordinasi rujukan</h2>
                <p class="small text-secondary mb-0">Koordinasi fasilitas eksternal belum tersedia dalam simulasi kios.</p>
            </div>
        </div>
    </div>

    {{-- Baris Bawah: Status Penyimpanan & Panduan Jalur Evakuasi --}}
    <div class="bg-white rounded-4 p-3 mt-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="border: 1px solid #DCEBE8;">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <a href="{{ route('warga.sync.status') }}" class="btn bg-white border px-3 py-2 rounded-3 fw-semibold small" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
                &#128190; Lihat Simulasi Status Penyimpanan (W21)
            </a>
            <span class="text-secondary small">Mode simulasi: status penyimpanan lokal &amp; rujukan hanya demonstrasi antarmuka.</span>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('warga.ews.result') }}" class="btn bg-white border px-3 py-2 rounded-3 fw-semibold small" style="color: #991B1B; border-color: #F3B4B4 !important;">
                &larr; Kembali ke Hasil EWS
            </a>
            <button type="button" id="evacuationGuideBtn" class="btn sehati-btn-soft px-4 py-2 rounded-3">
                &#10148; Panduan Jalur Evakuasi
            </button>
        </div>
    </div>

    {{-- Panel Jalur Evakuasi (Muncul saat diklik) --}}
    <div id="evacuationPanel" class="mt-3 p-4 rounded-4 d-none" style="background-color: #FEF7E6; border: 1.5px solid #F5D08A;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small" style="color: #92400E;">&#128682; Panduan bantuan setempat</strong>
            <button type="button" id="closeEvacuationBtn" class="btn btn-sm btn-outline-secondary py-0 px-2" style="min-height:auto;">Tutup</button>
        </div>
        <p class="small mb-0" style="color: #78350F;">
            Minta petugas kios mendampingi Anda dan ikuti arahan setempat.
        </p>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const evacBtn = document.getElementById('evacuationGuideBtn');
    const evacPanel = document.getElementById('evacuationPanel');
    const closeEvacBtn = document.getElementById('closeEvacuationBtn');

    evacBtn.addEventListener('click', () => {
        evacPanel.classList.toggle('d-none');
    });
    closeEvacBtn.addEventListener('click', () => {
        evacPanel.classList.add('d-none');
    });
});
</script>
@endpush
@endsection