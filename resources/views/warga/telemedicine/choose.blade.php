{{-- Rahmadevi: W23; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div data-availability="warga" data-date="{{ now('Asia/Jakarta')->toDateString() }}" class="mx-auto w-100" style="max-width: 1020px;">
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;">
                &#127973; PORTAL WARGA / LAYANAN TELEMEDICINE
            </div>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Pilih Layanan Konsultasi</h1>
            <p class="mb-0 small" style="color: #4A6663;">Dapatkan akses konsultasi dan arahan tenaga kesehatan melalui layanan telemedisin SEHATI secara mandiri atau didampingi kader Posyandu.</p>
        </div>

        <span class="badge rounded-pill px-3 py-2 bg-white" style="color: #0D655D; border: 1px solid #CBE4DF; font-size: 0.72rem;">
            &bull; Layanan Telehealth Terintegrasi
        </span>
    </div>

    <div class="rounded-4 p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: #F4FAF9; border: 1px solid #B5D5CE;">
        <div class="d-flex align-items-center gap-3 small">
            <span class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0" style="width: 34px; height: 34px; background-color: #0B4F4A;">&#128337;</span>
            <div>
                <div class="fw-bold" style="color: #0B4F4A;">Ketentuan Jam Operasional Kios &amp; Telemedisin Dokter</div>
                <div class="text-secondary" style="font-size: 0.74rem;">
                    <strong>08.00 – 12.00 WIB:</strong> Pemeriksaan Mandiri Sensor IoT Only &nbsp;&bull;&nbsp;
                    <strong>13.00 – 16.00 WIB:</strong> Sesi Video Call Dokter (Durasi 30 Menit / Sesi)
                </div>
            </div>
        </div>
        <span class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.7rem;">
            Waktu layanan WIB
        </span>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <section class="bg-white rounded-4 p-4 h-100 border">
                <h2 class="h5 fw-bold font-serif-sehati">Konsultasi Sekarang</h2>
                <p data-availability-occupied hidden class="small text-secondary">Kios sedang digunakan.</p>
                <p class="small">Ketersediaan jadwal berbeda dari kesiapan sesi konsultasi.</p>
                <a class="btn sehati-btn-primary w-100 rounded-3" href="{{ route('warga.telemedicine.session') }}">Lihat reservasi saya</a>
            </section>
        </div>
        <div class="col-md-6">
            <section class="bg-white rounded-4 p-4 h-100 border">
                <h2 class="h5 fw-bold font-serif-sehati">Jadwalkan Sesi Video Call</h2>
                <p data-availability-status role="status" class="small">Memuat jadwal hari ini…</p>
                <a data-availability-link href="{{ route('warga.appointment.slots') }}" class="btn bg-white border w-100 rounded-3 fw-semibold">Lihat jadwal konsultasi</a>
            </section>
        </div>
    </div>
    <a href="{{ route('warga.ews.result') }}" class="small fw-semibold">Kembali ke hasil pemeriksaan</a>
</div>
@endsection
