{{-- Rahmadevi: W09; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<form data-screening-step="attempt">
<div class="mx-auto w-100" style="max-width: 1060px;">
    {{-- Top Step Pill Navigation --}}
    <div class="d-flex justify-content-center mb-3">
        <div class="bg-white rounded-pill px-2 py-1 d-inline-flex gap-2 shadow-sm" style="border: 1px solid #DCEBE8;">
            <span class="badge rounded-pill px-3 py-2" style="background-color: #0B4F4A; color: #FFFFFF; font-size: 0.72rem;">Pengukuran IoT</span>
            <span class="badge rounded-pill px-3 py-2 text-secondary" style="font-size: 0.72rem;">Hasil Triase</span>
            <span class="badge rounded-pill px-3 py-2 text-secondary" style="font-size: 0.72rem;">Telemedisin</span>
        </div>
    </div>

    {{-- Banner Header Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-white d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; color: #0B4F4A;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M2 12h4l3-9 4 18 3-9h6"/>
                </svg>
            </div>
            <div>
                <span class="badge rounded-pill px-3 py-1 mb-1" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                    &bull; Pemeriksaan IoT &bull; Kios Anjungan
                </span>
                <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Panduan Pengukuran Alat Kesehatan IoT</h1>
                <p class="mb-0 small" style="color: #4A6663;">Silakan gunakan alat sensor yang tersedia di meja kios satu per satu didampingi kader. Pastikan posisi duduk santai dan nyaman.</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="d-none d-md-block">
                <x-sehati-logo :height="76" />
            </div>
        </div>
    </div>

    {{-- Stepper 4 Tahap Sensor IoT --}}
    <div class="row g-2 mb-4" id="iotStepperRow">
        @php
            $steps = [
                1 => ['title' => 'Tensimeter', 'sub' => '(Tekanan Darah)'],
                2 => ['title' => 'Oximeter', 'sub' => '(SpO2 dan Nadi)'],
                3 => ['title' => 'Termometer', 'sub' => '(Suhu Tubuh)'],
                4 => ['title' => 'Timbangan & Tinggi', 'sub' => '(Berat dan Tinggi Badan)'],
            ];
        @endphp
        @foreach($steps as $num => $st)
            <div class="col-6 col-md-3">
                <button type="button" class="btn w-100 text-start p-3 rounded-pill d-flex align-items-center gap-2 step-tab-btn {{ $num === 1 ? 'active' : '' }}" data-step="{{ $num }}">
                    <span class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0 step-num-badge" style="width: 28px; height: 28px; font-size: 0.8rem;">
                        {{ $num }}
                    </span>
                    <div class="lh-sm overflow-hidden">
                        <div class="text-uppercase fw-bold step-label-top" style="font-size: 0.58rem;">Tahap {{ $num }}</div>
                        <div class="fw-bold small text-truncate">{{ $st['title'] }}</div>
                        <div class="text-truncate" style="font-size: 0.68rem; opacity: 0.85;">{{ $st['sub'] }}</div>
                    </div>
                </button>
            </div>
        @endforeach
    </div>

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri: Panel Aktif Sensor IoT --}}
        <div class="col-lg-8">
            {{-- STEP 1: TENSIMETER --}}
            <div id="stepPanel1" class="bg-white rounded-4 p-4 shadow-sm" style="border: 1px solid #E3ECEA;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="small fw-bold" style="color: #0B4F4A;">Hasil Pembacaan Tensimeter:</span>

                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Tekanan Darah (SYS / DIA)</div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span id="bpValueDisplay" class="fw-bold" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;" data-measurement="BP">—</span>
                                <span class="text-secondary fw-semibold small">mmHg</span>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                                <span id="bpStatusPill" class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Menunggu data</span>
                                <small class="text-secondary" style="font-size: 0.7rem;">Unit sesuai pembacaan</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100 d-flex flex-column justify-content-between" style="background-color: #EEF7F5;">
                            <div>
                                <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Denyut Nadi (Oksimeter)</div>
                                <div class="d-flex align-items-baseline justify-content-between">
                                    <div>
                                        <span id="bpPulseDisplay" class="fw-bold" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;" data-measurement="PULSE">—</span>
                                        <span class="text-secondary fw-semibold small ms-1">bpm</span>
                                    </div>
                                    <span class="badge rounded-pill px-2 py-1" style="background-color: #0B4F4A; color: #fff; font-size: 0.62rem;">Oksimeter</span>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-4 text-white d-flex align-items-start gap-3" style="background-color: #0B4F4A;">
                    <span class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-1" style="width: 22px; height: 22px; font-size: 0.75rem;">i</span>
                    <div>
                        <div id="bpBannerTitle" class="fw-bold font-serif-sehati small mb-1">Pembacaan tensimeter</div>
                        <div id="bpBannerDesc" style="font-size: 0.76rem; opacity: 0.92;">Nilai tampil setelah pembacaan dari perangkat diterima.</div>
                    </div>
                </div>
            </div>

            {{-- STEP 2: PULSE OXIMETER --}}
            <div id="stepPanel2" class="bg-white rounded-4 p-4 shadow-sm d-none" style="border: 1px solid #E3ECEA;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="small fw-bold" style="color: #0B4F4A;">Hasil Pembacaan Pulse Oximeter:</span>

                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Saturasi Oksigen (SpO<sub>2</sub>)</div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span id="spo2ValueDisplay" class="fw-bold" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;" data-measurement="SPO2">—</span>
                                <span class="fw-bold" style="color: #0B4F4A;">% SpO<sub>2</sub></span>
                            </div>
                            <span id="spo2StatusPill" class="badge rounded-pill px-3 py-1 mb-3" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Menunggu data</span>
                            <div class="text-secondary" style="font-size: 0.72rem;">Gunakan oksimeter sesuai petunjuk petugas</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Denyut Nadi (Pulse)</div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span id="pulseValueDisplay2" class="fw-bold" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;" data-measurement="PULSE">—</span>
                                <span class="text-secondary fw-semibold small">bpm</span>
                            </div>
                            <span id="pulseStatusPill2" class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Menunggu data</span>

                            <div class="d-flex justify-content-between text-secondary" style="font-size: 0.68rem;">
                                <span>Pembacaan dari oksimeter</span>
                                <span class="fw-semibold" style="color: #0D655D;">Sensor Plethysmogram</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-4 text-white d-flex align-items-start gap-3" style="background-color: #0B4F4A;">
                    <span class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-1" style="width: 22px; height: 22px; font-size: 0.75rem;">i</span>
                    <div>
                        <div class="fw-bold font-serif-sehati small mb-1">Evaluasi Otomatis Sensor Oksimetri</div>
                        <div id="oxiBannerDesc" style="font-size: 0.76rem; opacity: 0.92;">Nilai tampil setelah pembacaan dari perangkat diterima.</div>
                    </div>
                </div>
            </div>

            {{-- STEP 3: TERMOMETER --}}
            <div id="stepPanel3" class="bg-white rounded-4 p-4 shadow-sm d-none" style="border: 1px solid #E3ECEA;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="small fw-bold" style="color: #0B4F4A;">Hasil Pembacaan Termometer:</span>

                </div>

                <div class="p-4 rounded-4 text-center mb-3" style="background-color: #EEF7F5;">
                    <div class="text-uppercase fw-bold mb-2" style="font-size: 0.7rem; color: #3A5653;">Suhu Tubuh Terukur (Non-Kontak)</div>
                    <div class="fw-bold mb-2" style="font-size: 3rem; color: #0B4F4A; line-height: 1;">
                        <span id="tempValueDisplay" data-measurement="TEMPERATURE">—</span> <span class="fs-4">&deg;C</span>
                    </div>
                    <span id="tempStatusPill" class="badge rounded-pill px-3 py-1 mb-3" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.72rem;">Menunggu data</span>


                </div>

                <div class="p-3 rounded-4 text-white d-flex align-items-start gap-3" style="background-color: #0B4F4A;">
                    <span class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-1" style="width: 22px; height: 22px; font-size: 0.75rem;">i</span>
                    <div>
                        <div class="fw-bold font-serif-sehati small mb-1">Hasil Pengukuran Suhu Tubuh</div>
                        <div id="tempBannerDesc" style="font-size: 0.76rem; opacity: 0.92;">Nilai tampil setelah pembacaan dari perangkat diterima.</div>
                    </div>
                </div>
            </div>

            {{-- STEP 4: BERAT & TINGGI BADAN --}}
            <div id="stepPanel4" class="bg-white rounded-4 p-4 shadow-sm d-none" style="border: 1px solid #E3ECEA;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="small fw-bold" style="color: #0B4F4A;">Hasil Pembacaan Antropometri (IMT):</span>

                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Berat Badan</div>
                            <div class="fw-bold mb-2" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;">
                                <span id="weightValueDisplay" data-measurement="WEIGHT">—</span> <span class="fs-5">kg</span>
                            </div>
                            <span class="badge rounded-pill px-3 py-1 mb-3" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Menunggu data</span>
                            <div class="text-secondary" style="font-size: 0.68rem;">Sensor Load Cell Presisi Tinggi &bull; Tara: 0.00 kg</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Tinggi / Panjang Badan</div>
                            <div class="fw-bold mb-2" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;">
                                <span id="heightValueDisplay" data-measurement="HEIGHT">—</span> <span class="fs-5">cm</span>
                            </div>
                            <span class="badge rounded-pill px-3 py-1 mb-3" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Menunggu data</span>
                            <div class="text-secondary" style="font-size: 0.68rem;">Akurasi Sensor Tiang Ultrasonik: &plusmn;0.5 cm</div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">Estimasi Indeks Massa Tubuh (IMT): <span id="bmiValueDisplay" data-measurement="BMI">—</span></div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Dihitung otomatis dari Berat Badan dan Tinggi Badan terukur.</div>
                    </div>
                    <span id="bmiStatusPill" class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.7rem;">Menunggu data</span>
                </div>

                <div class="p-3 rounded-4 text-white d-flex align-items-start gap-3" style="background-color: #0B4F4A;">
                    <span class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-1" style="width: 22px; height: 22px; font-size: 0.75rem;">i</span>
                    <div>
                        <div class="fw-bold font-serif-sehati small mb-1">Pembacaan antropometri</div>
                        <div style="font-size: 0.76rem; opacity: 0.92;">
                            Periksa kelengkapan hasil sebelum melanjutkan ke validasi.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Status 4 Perangkat + Kalkulasi EWS Real-Time (Worst-Case Priority) --}}
        <div class="col-lg-4">
            <div class="bg-white rounded-4 p-4 shadow-sm" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Status 4 Perangkat IoT</h2>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Status Kios</span>
                </div>

                <x-screening-input name="device_id" label="ID perangkat dari petugas" />
                <x-screening-input name="group" label="Kelompok pengukuran" :choices="[
                    'BLOOD_PRESSURE'=>'Tekanan darah','PULSE_OXIMETER'=>'Oksimeter',
                    'temperature'=>'Suhu','weight'=>'Berat','height'=>'Tinggi']" />
                <button type="submit" class="btn sehati-btn-primary mb-2">Mulai pembacaan</button>
                <p class="small text-secondary mt-2" role="status" aria-live="polite"></p>
                {{-- Status server --}}
                <div id="ewsLiveSummaryBox" class="p-3 rounded-3 mb-3" style="background-color: #FEF7E6; border: 1px solid #F5D08A;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-uppercase" style="font-size: 0.64rem; color: #92400E;">Status Pengukuran</span>
                        <span id="ewsLiveBadge" data-acquisition-count class="badge rounded-pill px-2 py-1" style="background-color: #D97706; color: #fff; font-size: 0.68rem;">Menunggu data</span>
                    </div>
                    <div id="ewsLiveReason" data-acquisition-status style="font-size: 0.7rem; color: #78350F; line-height: 1.4;">Nilai tampil setelah pembacaan dari perangkat diterima.</div>
                </div>

                <div class="d-flex flex-column gap-2" id="deviceListSidebar">
                    <div class="p-3 rounded-3 device-card active" data-dev="1" style="background-color: #E7F4F1;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="fw-bold small" style="color: #0B4F4A;">Tensimeter Lengan Atas</div>
                            <span id="devBadge1" class="badge rounded-pill" style="background-color:#E7F4F1;color:#0D655D;font-size:0.66rem;">Menunggu data</span>
                        </div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Manset yang dipilih petugas</div>
                    </div>

                    <div class="p-3 rounded-3 device-card" data-dev="2" style="background-color: #F7FCFB;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="fw-bold small" style="color: #0B4F4A;">Pulse Oximeter</div>
                            <span id="devBadge2" class="badge rounded-pill" style="background-color:#E7F4F1;color:#0D655D;font-size:0.66rem;">Menunggu data</span>
                        </div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Jari Telunjuk Kanan / Kiri</div>
                    </div>

                    <div class="p-3 rounded-3 device-card" data-dev="3" style="background-color: #F7FCFB;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="fw-bold small" style="color: #0B4F4A;">Termometer Inframerah</div>
                            <span id="devBadge3" class="badge rounded-pill" style="background-color:#E7F4F1;color:#0D655D;font-size:0.66rem;">Menunggu data</span>
                        </div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Sensor Non-Kontak Dahi (3-5 cm)</div>
                    </div>

                    <div class="p-3 rounded-3 device-card" data-dev="4" style="background-color: #F7FCFB;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="fw-bold small" style="color: #0B4F4A;">Timbangan dan Tinggi Badan</div>
                            <span id="devBadge4" class="badge rounded-pill" style="background-color:#E7F4F1;color:#0D655D;font-size:0.66rem;">Menunggu data</span>
                        </div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Sensor Pijakan &amp; Ultrasonik Kepala</div>
                    </div>
                </div>

                <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                    <span class="text-secondary" style="font-size: 0.72rem;">Kendala alat?</span>
                    <span class="small text-secondary">Hubungi petugas kios.</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-1">
        <a href="{{ route('warga.sync.status') }}" class="btn sehati-btn-soft px-4 py-2">Status pengiriman</a>
        <button type="button" data-read-measurements class="btn sehati-btn-soft px-4 py-2">Muat pembacaan</button>
        <a href="{{ route('warga.screening.validate') }}" id="nextStepBtn" class="btn sehati-btn-primary px-4 py-3 rounded-pill">Validasi pengukuran</a>
    </div>
</div>


</form>
@endsection
