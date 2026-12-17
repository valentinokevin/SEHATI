{{-- Rahmadevi: W24; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div data-availability="warga" class="mx-auto w-100" style="max-width: 1020px;">
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;">
                PORTAL WARGA / JADWAL TELEMEDICINE
            </div>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Jadwalkan Konsultasi Video Call</h1>
            <p class="mb-0 small" style="color: #4A6663;">Pilih tanggal (hari ini atau hari-hari berikutnya) dan sesi video call berdurasi 30 menit di rentang pukul 13.00 – 16.00 WIB sesuai ketersediaan dokter.</p>
        </div>
        <span class="badge rounded-pill px-3 py-2 bg-white" style="color: #0D655D; border: 1px solid #CBE4DF; font-size: 0.72rem;">
            &#128197; Penjadwalan Konsultasi
        </span>
    </div>

    <div class="row g-4 mb-4">
        <section class="col-md-5">
            <div class="bg-white rounded-4 p-4 h-100 border">
                <h2 class="h6 fw-bold font-serif-sehati">Tanggal konsultasi</h2>
                <input type="date" aria-label="Tanggal konsultasi WIB" class="form-control mt-3"
                       data-availability-date value="{{ now('Asia/Jakarta')->toDateString() }}"
                       min="{{ now('Asia/Jakarta')->toDateString() }}">
                <div class="d-flex flex-wrap gap-2 mt-3">
                    @foreach (range(0, 6) as $offset)
                        @php($day = now('Asia/Jakarta')->startOfDay()->addDays($offset))
                        <button type="button" class="btn sehati-btn-soft btn-sm" data-availability-day="{{ $day->toDateString() }}"
                                aria-label="{{ $day->toDateString() }} WIB">{{ $day->format('d M') }}</button>
                    @endforeach
                </div>
                <p class="small mt-3 mb-0">Jam konsultasi 13.00–16.00 WIB.</p>
            </div>
        </section>
        <section class="col-md-7">
            <div class="bg-white rounded-4 p-4 h-100 border">
                <h2 class="h6 fw-bold font-serif-sehati">Slot Video Call Dokter</h2>
                <p data-availability-status role="status" class="small mb-3">Memuat jadwal…</p>
                <p data-availability-occupied hidden class="small text-secondary">Kios sedang digunakan. Slot berikutnya tetap mengikuti jadwal server.</p>
                <div data-availability-slots class="row g-2"></div>
            </div>
        </section>
    </div>

    <div class="rounded-4 p-4 mb-4" style="background-color: #E7F4F1; border: 1.5px solid #B5D5CE;">
        <h2 class="h6 fw-bold font-serif-sehati">Ringkasan Jadwal Konsultasi</h2>
        <p data-availability-selection class="small mb-1">Belum ada slot dipilih.</p>
        <p class="small mb-0">Ketersediaan dapat berubah hingga reservasi tercatat.</p>
        <p data-booking-result role="status" class="small mb-0"></p>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <a href="{{ route('warga.telemedicine.choose') }}" class="btn sehati-btn-soft px-4 py-2 rounded-3">
            &larr; Kembali Pilih Layanan
        </a>

        <button type="button" id="confirmScheduleBtn" disabled class="btn sehati-btn-primary px-4 py-3 rounded-3">
            &#10003; Konfirmasi Jadwal Konsultasi
        </button>
    </div>
</div>

@endsection
