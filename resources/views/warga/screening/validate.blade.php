{{-- Rahmadevi: W10; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Indikator Tahap --}}
    <div class="d-flex justify-content-end mb-3">
        <div class="bg-white rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2 shadow-sm" style="border: 1px solid #DCEBE8;">
            <span class="fw-bold text-uppercase" style="font-size: 0.68rem; color: #3A5653;">Tahap Pemeriksaan 5/5</span>
            <div class="d-flex gap-1">
                @for($i = 0; $i < 5; $i++)
                    <span class="rounded-pill" style="width: 16px; height: 6px; background-color: #0B4F4A;"></span>
                @endfor
            </div>
        </div>
    </div>

    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                &bull; Tahap Akhir Pemeriksaan
            </span>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Ringkasan Hasil Pemeriksaan</h1>
            <p class="mb-0 small" style="color: #4A6663;">Periksa kembali hasil pengukuran kesehatan Anda sebelum melanjutkan ke proses skrining.</p>
        </div>
        <div class="d-none d-sm-block">
            <x-sehati-logo :height="82" />
        </div>
    </div>

    {{-- Strip Identitas Pasien --}}
    <div class="bg-white rounded-4 px-4 py-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="border: 1px solid #DCEBE8;">
        <div class="d-flex flex-wrap align-items-center gap-4">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background-color: #E7F4F1; color: #0D655D;">&#128100;</div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Nama Pasien</div>
                    <div class="fw-bold small" style="color: #0B4F4A;">Siti Aminah</div>
                </div>
            </div>
            <div class="border-start ps-3">
                <div class="text-muted" style="font-size: 0.68rem;">Usia</div>
                <div class="fw-bold small" style="color: #0B4F4A;">58 Tahun</div>
            </div>
            <div class="border-start ps-3">
                <div class="text-muted" style="font-size: 0.68rem;">Jenis Kelamin</div>
                <div class="fw-bold small" style="color: #0B4F4A;">Perempuan</div>
            </div>
            <div class="border-start ps-3">
                <div class="text-muted" style="font-size: 0.68rem;">ID Pemeriksaan</div>
                <span class="badge rounded-2 font-monospace" style="background-color: #E7F4F1; color: #0B4F4A;">RES-20261008-01</span>
            </div>
        </div>
        <span class="badge rounded-pill px-3 py-2" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.74rem;">
            &#10003; Data Terverifikasi
        </span>
    </div>

    {{-- Judul Bagian Parameter --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Hasil Pengukuran Kesehatan</h2>
        <span class="small fw-semibold" style="color: #0D655D;">Sinkronisasi Otomatis Selesai</span>
    </div>

    {{-- Grid 6 Parameter Hasil Pengukuran --}}
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">Tekanan Darah</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Tensimeter Digital Manset</div>
                    </div>
                    <span class="rounded-2 p-2" style="background-color: #E7F4F1; color: #0D655D;">&#9829;</span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span id="valBp" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;">148/95</span>
                    <span class="text-secondary small">mmHg</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">Saturasi Oksigen (SpO2)</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Pulse Oximeter Fingerclip</div>
                    </div>
                    <span class="rounded-2 p-2" style="background-color: #E7F4F1; color: #0D655D;">&#128168;</span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span id="valSpo2" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;">96</span>
                    <span class="text-secondary small">%</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">Denyut Nadi / Heart Rate</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Pulse Oximeter Optical</div>
                    </div>
                    <span class="rounded-2 p-2" style="background-color: #E7F4F1; color: #0D655D;">&#128147;</span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span id="valPulse" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;">105</span>
                    <span class="text-secondary small">BPM</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">Suhu Tubuh</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Infrared Thermal Sensor</div>
                    </div>
                    <span class="rounded-2 p-2" style="background-color: #E7F4F1; color: #0D655D;">&#127777;</span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span id="valTemp" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;">36,8</span>
                    <span class="text-secondary small">&deg;C</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">Berat Badan</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Digital Weight Scale</div>
                    </div>
                    <span class="rounded-2 p-2" style="background-color: #E7F4F1; color: #0D655D;">&#9878;</span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span id="valWeight" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;">62,4</span>
                    <span class="text-secondary small">kg</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">Tinggi Badan</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Ultrasonic Height Stadiometer</div>
                    </div>
                    <span class="rounded-2 p-2" style="background-color: #E7F4F1; color: #0D655D;">&#128207;</span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span id="valHeight" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;">156</span>
                    <span class="text-secondary small">cm</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Strip IMT --}}
    <div class="bg-white rounded-4 p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border: 1px solid #DCEBE8;">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 p-2" style="background-color: #E7F4F1; color: #0D655D;">&#128202;</div>
            <div>
                <div class="fw-bold small" style="color: #0B4F4A;">Indeks Massa Tubuh (IMT): <span id="valBmi" class="font-serif-sehati">25,6 kg/m&sup2;</span></div>
                <div class="text-secondary" style="font-size: 0.7rem;">Dihitung berdasarkan berat dan tinggi badan.</div>
            </div>
        </div>
        <span id="valBmiBadge" class="badge rounded-pill px-3 py-2" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.72rem;">Rentang Normal (18,5 – 24,9)</span>
    </div>

    {{-- Panel Validasi Kelengkapan Data --}}
    <div class="rounded-4 p-4 mb-4" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-bold font-serif-sehati" style="color: #0B4F4A;">&#9745; Validasi Kelengkapan Data</div>
            <span class="small fw-bold" style="color: #0D655D;">6 dari 6 parameter berhasil terbaca</span>
        </div>
        <div class="progress mb-2" style="height: 8px; border-radius: 999px;">
            <div class="progress-bar" style="width: 100%; background-color: #0B4F4A;"></div>
        </div>
        <div class="text-secondary" style="font-size: 0.74rem;">
            &#9432; Pastikan hasil pengukuran sudah sesuai sebelum melanjutkan ke tahap analisis EWS.
        </div>
    </div>

    {{-- Baris Tombol Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('warga.screening.measurement') }}" class="btn sehati-btn-soft px-4 py-2 d-inline-flex align-items-center gap-2">
                <span>&#8635;</span>
                <span>Ukur Ulang</span>
            </a>
            <a href="{{ route('warga.screening.error') }}" class="btn bg-white border px-4 py-2 rounded-3 fw-semibold d-inline-flex align-items-center gap-2" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
                <span>&#9888;</span>
                <span>Catat Kendala</span>
            </a>
        </div>

        <a href="{{ route('warga.ews.processing') }}" class="btn sehati-btn-primary px-4 py-3 rounded-4 d-inline-flex align-items-center gap-2">
            <span>Konfirmasi Hasil &amp; Lihat EWS</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const saved = sessionStorage.getItem('sehati_vitals');
    if (saved) {
        const v = JSON.parse(saved);
        document.getElementById('valBp').textContent = v.bp.replace(/\s+/g, '');
        document.getElementById('valSpo2').textContent = v.spo2;
        document.getElementById('valPulse').textContent = v.pulse;
        document.getElementById('valTemp').textContent = v.temp.replace('.', ',');
    }
});
</script>
@endpush
@endsection