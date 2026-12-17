{{-- Rahmadevi: W10; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<form data-screening-step="validation">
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

    <div class="bg-white rounded-4 px-4 py-3 mb-4 border d-flex flex-wrap gap-3">
        <span class="fw-bold">Pemeriksaan aktif</span><span data-visit-label class="text-secondary font-monospace"></span>
    </div>

    {{-- Judul Bagian Parameter --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Hasil Pengukuran Kesehatan</h2>
        <span class="small fw-semibold" style="color: #0D655D;">Pembacaan dari server</span>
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
                    <span id="valBp" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;" data-measurement="BP">—</span>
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
                    <span id="valSpo2" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;" data-measurement="SPO2">—</span>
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
                    <span id="valPulse" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;" data-measurement="PULSE">—</span>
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
                    <span id="valTemp" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;" data-measurement="TEMPERATURE">—</span>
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
                    <span id="valWeight" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;" data-measurement="WEIGHT">—</span>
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
                    <span id="valHeight" class="fw-bold" style="font-size: 2rem; color: #0B4F4A;" data-measurement="HEIGHT">—</span>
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
                <div class="fw-bold small" style="color: #0B4F4A;">Indeks Massa Tubuh (IMT): <span id="valBmi" class="font-serif-sehati" data-measurement="BMI">—</span></div>
                <div class="text-secondary" style="font-size: 0.7rem;">Dihitung berdasarkan berat dan tinggi badan.</div>
            </div>
        </div>
        <span id="valBmiBadge" class="badge rounded-pill px-3 py-2" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.72rem;">Estimasi dari pengukuran</span>
    </div>

    {{-- Panel Validasi Kelengkapan Data --}}
    <div class="rounded-4 p-4 mb-4" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-bold font-serif-sehati" style="color: #0B4F4A;">&#9745; Validasi Kelengkapan Data</div>
            <span role="status" class="small fw-bold" style="color: #0D655D;">Menunggu validasi</span>
        </div>
        <div class="progress mb-2" style="height: 8px; border-radius: 999px;">
            <div data-validation-progress class="progress-bar" style="width: 0%; background-color: #0B4F4A;"></div>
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
            <button type="submit" class="btn sehati-btn-soft">Periksa pembacaan</button>
        </div>

        <a data-process-result hidden href="{{ route('warga.ews.processing') }}" class="btn sehati-btn-primary px-4 py-3 rounded-4 d-inline-flex align-items-center gap-2">
            <span>Konfirmasi Hasil &amp; Lihat EWS</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
</div>
</form>
@endsection
