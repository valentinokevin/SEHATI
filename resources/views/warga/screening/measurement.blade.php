{{-- Rahmadevi: W09; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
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
            <div class="bg-white rounded-3 px-3 py-2 d-flex align-items-center gap-2 border" style="border-color: #D5EAE5 !important;">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 34px; height: 34px; background-color: #0D655D; font-size: 0.75rem;">SA</div>
                <div>
                    <div class="text-uppercase fw-bold" style="font-size: 0.58rem; color: #647C79;">Data Warga</div>
                    <div class="fw-bold" style="font-size: 0.76rem; color: #0B4F4A;">Ibu Siti Aminah (58 Thn)</div>
                    <div class="font-monospace text-secondary" style="font-size: 0.65rem;">NIK: 3201 &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; 0003</div>
                </div>
            </div>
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
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn fw-semibold tool-level-btn" data-tool="tensimeter" data-lvl="hijau" style="background-color:#D1FADF;color:#027A48;min-height:auto;">Normal (Hijau)</button>
                        <button type="button" class="btn fw-semibold tool-level-btn active" data-tool="tensimeter" data-lvl="kuning" style="background-color:#FEF0C7;color:#B54708;min-height:auto;">Waspada (Kuning)</button>
                        <button type="button" class="btn fw-semibold tool-level-btn" data-tool="tensimeter" data-lvl="merah" style="background-color:#FEE4E2;color:#B42318;min-height:auto;">Kritis (Merah)</button>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Tekanan Darah (SYS / DIA)</div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span id="bpValueDisplay" class="fw-bold" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;">148 / 95</span>
                                <span class="text-secondary fw-semibold small">mmHg</span>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                                <span id="bpStatusPill" class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.68rem;">TENSI MENINGKAT (KUNING)</span>
                                <small class="text-secondary" style="font-size: 0.7rem;">Rujukan Umum: &lt; 120/80</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100 d-flex flex-column justify-content-between" style="background-color: #EEF7F5;">
                            <div>
                                <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Denyut Nadi (Tensimeter)</div>
                                <div class="d-flex align-items-baseline justify-content-between">
                                    <div>
                                        <span id="bpPulseDisplay" class="fw-bold" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;">96</span>
                                        <span class="text-secondary fw-semibold small ms-1">bpm</span>
                                    </div>
                                    <span class="badge rounded-pill px-2 py-1" style="background-color: #0B4F4A; color: #fff; font-size: 0.62rem;">Gelombang Nadi</span>
                                </div>
                            </div>
                            <svg class="w-100 mt-3" height="28" viewBox="0 0 240 30" fill="none">
                                <path d="M0 15 H45 L55 5 L65 25 L75 15 H115 L125 4 L135 26 L145 15 H185 L195 6 L205 24 L215 15 H240" stroke="#0D655D" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-4 text-white d-flex align-items-start gap-3" style="background-color: #0B4F4A;">
                    <span class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-1" style="width: 22px; height: 22px; font-size: 0.75rem;">i</span>
                    <div>
                        <div id="bpBannerTitle" class="fw-bold font-serif-sehati small mb-1">Tekanan darah meningkat</div>
                        <div id="bpBannerDesc" style="font-size: 0.76rem; opacity: 0.92;">
                            Tekanan darah 148/95 mmHg perlu ditinjau tenaga kesehatan. Kader Siti Rahma dapat membantu pengukuran ulang dan tindak lanjut sesuai arahan dokter.
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 2: PULSE OXIMETER --}}
            <div id="stepPanel2" class="bg-white rounded-4 p-4 shadow-sm d-none" style="border: 1px solid #E3ECEA;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="small fw-bold" style="color: #0B4F4A;">Hasil Pembacaan Pulse Oximeter:</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn fw-semibold tool-level-btn active" data-tool="oksimeter" data-lvl="hijau" style="background-color:#D1FADF;color:#027A48;min-height:auto;">Normal (Hijau)</button>
                        <button type="button" class="btn fw-semibold tool-level-btn" data-tool="oksimeter" data-lvl="kuning" style="background-color:#FEF0C7;color:#B54708;min-height:auto;">Waspada (Kuning)</button>
                        <button type="button" class="btn fw-semibold tool-level-btn" data-tool="oksimeter" data-lvl="merah" style="background-color:#FEE4E2;color:#B42318;min-height:auto;">Kritis (Merah)</button>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Saturasi Oksigen (SpO<sub>2</sub>)</div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span id="spo2ValueDisplay" class="fw-bold" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;">98</span>
                                <span class="fw-bold" style="color: #0B4F4A;">% SpO<sub>2</sub></span>
                            </div>
                            <span id="spo2StatusPill" class="badge rounded-pill px-3 py-1 mb-3" style="background-color: #D1FADF; color: #027A48; font-size: 0.68rem;">OPTIMAL (HIJAU)</span>
                            <div class="text-secondary" style="font-size: 0.72rem;">Rujukan Normal: 95 – 100%</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Denyut Nadi (Pulse)</div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span id="pulseValueDisplay2" class="fw-bold" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;">82</span>
                                <span class="text-secondary fw-semibold small">bpm</span>
                            </div>
                            <span id="pulseStatusPill2" class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #D1FADF; color: #027A48; font-size: 0.68rem;">NORMAL (HIJAU)</span>
                            <svg class="w-100 my-2" height="24" viewBox="0 0 240 30" fill="none">
                                <path d="M0 15 H45 L55 5 L65 25 L75 15 H115 L125 4 L135 26 L145 15 H185 L195 6 L205 24 L215 15 H240" stroke="#0D655D" stroke-width="2.2"/>
                            </svg>
                            <div class="d-flex justify-content-between text-secondary" style="font-size: 0.68rem;">
                                <span>Rujukan Istirahat: 60 – 100 bpm</span>
                                <span class="fw-semibold" style="color: #0D655D;">Sensor Plethysmogram</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-4 text-white d-flex align-items-start gap-3" style="background-color: #0B4F4A;">
                    <span class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-1" style="width: 22px; height: 22px; font-size: 0.75rem;">i</span>
                    <div>
                        <div class="fw-bold font-serif-sehati small mb-1">Evaluasi Otomatis Sensor Oksimetri</div>
                        <div id="oxiBannerDesc" style="font-size: 0.76rem; opacity: 0.92;">
                            Saturasi oksigen 98% dan denyut nadi 82 bpm berada pada rentang normal.
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 3: TERMOMETER --}}
            <div id="stepPanel3" class="bg-white rounded-4 p-4 shadow-sm d-none" style="border: 1px solid #E3ECEA;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="small fw-bold" style="color: #0B4F4A;">Hasil Pembacaan Termometer:</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn fw-semibold tool-level-btn active" data-tool="termometer" data-lvl="hijau" style="background-color:#D1FADF;color:#027A48;min-height:auto;">Normal (Hijau)</button>
                        <button type="button" class="btn fw-semibold tool-level-btn" data-tool="termometer" data-lvl="kuning" style="background-color:#FEF0C7;color:#B54708;min-height:auto;">Subfebris (Kuning)</button>
                        <button type="button" class="btn fw-semibold tool-level-btn" data-tool="termometer" data-lvl="merah" style="background-color:#FEE4E2;color:#B42318;min-height:auto;">Demam Tinggi (Merah)</button>
                    </div>
                </div>

                <div class="p-4 rounded-4 text-center mb-3" style="background-color: #EEF7F5;">
                    <div class="text-uppercase fw-bold mb-2" style="font-size: 0.7rem; color: #3A5653;">Suhu Tubuh Terukur (Non-Kontak)</div>
                    <div class="fw-bold mb-2" style="font-size: 3rem; color: #0B4F4A; line-height: 1;">
                        <span id="tempValueDisplay">36.6</span> <span class="fs-4">&deg;C</span>
                    </div>
                    <span id="tempStatusPill" class="badge rounded-pill px-3 py-1 mb-3" style="background-color: #D1FADF; color: #027A48; font-size: 0.72rem;">&bull; AFEBRIS (NORMAL)</span>

                    <div class="mx-auto my-2" style="max-width: 340px;">
                        <div class="progress" style="height: 8px; border-radius: 999px;">
                            <div class="progress-bar bg-info" style="width: 25%"></div>
                            <div class="progress-bar" style="width: 50%; background-color: #0B4F4A;"></div>
                            <div class="progress-bar bg-danger" style="width: 25%"></div>
                        </div>
                        <div class="d-flex justify-content-between text-secondary mt-1" style="font-size: 0.68rem;">
                            <span>35.0&deg;C</span>
                            <span class="fw-bold" style="color: #0B4F4A;">Rentang Ideal (36.1 - 37.2&deg;C)</span>
                            <span>39.0&deg;C</span>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-4 text-white d-flex align-items-start gap-3" style="background-color: #0B4F4A;">
                    <span class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-1" style="width: 22px; height: 22px; font-size: 0.75rem;">i</span>
                    <div>
                        <div class="fw-bold font-serif-sehati small mb-1">Hasil Pengukuran Suhu Tubuh</div>
                        <div id="tempBannerDesc" style="font-size: 0.76rem; opacity: 0.92;">
                            Suhu tubuh 36.6 &deg;C tergolong normal (afebris). Data otomatis disimpan ke sistem rekam medis anjungan.
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 4: BERAT & TINGGI BADAN --}}
            <div id="stepPanel4" class="bg-white rounded-4 p-4 shadow-sm d-none" style="border: 1px solid #E3ECEA;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="small fw-bold" style="color: #0B4F4A;">Hasil Pembacaan Antropometri (IMT):</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn fw-semibold tool-level-btn active" data-tool="antropometri" data-lvl="hijau" style="background-color:#D1FADF;color:#027A48;min-height:auto;">IMT Normal (Hijau)</button>
                        <button type="button" class="btn fw-semibold tool-level-btn" data-tool="antropometri" data-lvl="kuning" style="background-color:#FEF0C7;color:#B54708;min-height:auto;">IMT Berlebih (Kuning)</button>
                        <button type="button" class="btn fw-semibold tool-level-btn" data-tool="antropometri" data-lvl="merah" style="background-color:#FEE4E2;color:#B42318;min-height:auto;">Obesitas Berat (Merah)</button>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Berat Badan</div>
                            <div class="fw-bold mb-2" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;">
                                <span id="weightValueDisplay">55.0</span> <span class="fs-5">kg</span>
                            </div>
                            <span class="badge rounded-pill px-3 py-1 mb-3" style="background-color: #D1FADF; color: #027A48; font-size: 0.68rem;">&#10003; VALID &amp; STABIL</span>
                            <div class="text-secondary" style="font-size: 0.68rem;">Sensor Load Cell Presisi Tinggi &bull; Tara: 0.00 kg</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background-color: #EEF7F5;">
                            <div class="text-uppercase fw-bold mb-2" style="font-size: 0.68rem; color: #3A5653;">Tinggi / Panjang Badan</div>
                            <div class="fw-bold mb-2" style="font-size: 2.5rem; color: #0B4F4A; line-height: 1;">
                                <span id="heightValueDisplay">158</span> <span class="fs-5">cm</span>
                            </div>
                            <span class="badge rounded-pill px-3 py-1 mb-3" style="background-color: #D1FADF; color: #027A48; font-size: 0.68rem;">&#10003; TERKONFIRMASI</span>
                            <div class="text-secondary" style="font-size: 0.68rem;">Akurasi Sensor Tiang Ultrasonik: &plusmn;0.5 cm</div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">Estimasi Indeks Massa Tubuh (IMT): <span id="bmiValueDisplay">22.0 kg/m&sup2;</span></div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Dihitung otomatis dari Berat Badan dan Tinggi Badan terukur.</div>
                    </div>
                    <span id="bmiStatusPill" class="badge rounded-pill px-3 py-1" style="background-color: #D1FADF; color: #027A48; font-size: 0.7rem;">Rentang Normal (18,5 – 24,9)</span>
                </div>

                <div class="p-3 rounded-4 text-white d-flex align-items-start gap-3" style="background-color: #0B4F4A;">
                    <span class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 mt-1" style="width: 22px; height: 22px; font-size: 0.75rem;">i</span>
                    <div>
                        <div class="fw-bold font-serif-sehati small mb-1">Seluruh 4 Tahap Pengukuran Selesai</div>
                        <div style="font-size: 0.76rem; opacity: 0.92;">
                            Pengambilan data telah lengkap. Sistem menerapkan aturan keselamatan pasien (prioritas risiko tertinggi) untuk menghitung kategori EWS akhir.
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
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">Terhubung</span>
                </div>

                {{-- Indikator Agregasi Keselamatan EWS --}}
                <div id="ewsLiveSummaryBox" class="p-3 rounded-3 mb-3" style="background-color: #FEF7E6; border: 1px solid #F5D08A;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-uppercase" style="font-size: 0.64rem; color: #92400E;">Prediksi Kategori EWS</span>
                        <span id="ewsLiveBadge" class="badge rounded-pill px-2 py-1" style="background-color: #D97706; color: #fff; font-size: 0.68rem;">KUNING</span>
                    </div>
                    <div id="ewsLiveReason" style="font-size: 0.7rem; color: #78350F; line-height: 1.4;">
                        Aturan keselamatan aktif: minimal 1 parameter berstatus Kuning &rarr; Kategori akhir <strong>Kuning</strong>.
                    </div>
                </div>

                <div class="d-flex flex-column gap-2" id="deviceListSidebar">
                    <div class="p-3 rounded-3 device-card active" data-dev="1" style="background-color: #E7F4F1;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="fw-bold small" style="color: #0B4F4A;">Tensimeter Lengan Atas</div>
                            <span id="devBadge1" class="badge rounded-pill" style="background-color:#FEF0C7;color:#B54708;font-size:0.66rem;">Kuning</span>
                        </div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Omron HEM-7156 Bluetooth</div>
                    </div>

                    <div class="p-3 rounded-3 device-card" data-dev="2" style="background-color: #F7FCFB;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="fw-bold small" style="color: #0B4F4A;">Pulse Oximeter</div>
                            <span id="devBadge2" class="badge rounded-pill" style="background-color:#D1FADF;color:#027A48;font-size:0.66rem;">Hijau</span>
                        </div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Jari Telunjuk Kanan / Kiri</div>
                    </div>

                    <div class="p-3 rounded-3 device-card" data-dev="3" style="background-color: #F7FCFB;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="fw-bold small" style="color: #0B4F4A;">Termometer Inframerah</div>
                            <span id="devBadge3" class="badge rounded-pill" style="background-color:#D1FADF;color:#027A48;font-size:0.66rem;">Hijau</span>
                        </div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Sensor Non-Kontak Dahi (3-5 cm)</div>
                    </div>

                    <div class="p-3 rounded-3 device-card" data-dev="4" style="background-color: #F7FCFB;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="fw-bold small" style="color: #0B4F4A;">Timbangan dan Tinggi Badan</div>
                            <span id="devBadge4" class="badge rounded-pill" style="background-color:#D1FADF;color:#027A48;font-size:0.66rem;">Hijau</span>
                        </div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Sensor Pijakan &amp; Ultrasonik Kepala</div>
                    </div>
                </div>

                <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                    <span class="text-secondary" style="font-size: 0.72rem;">Kendala alat?</span>
                    <a id="reportSensorLink" href="{{ route('warga.screening.error') }}" class="small fw-semibold text-danger text-decoration-none">Laporkan Sensor &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-1">
        <button type="button" id="remeasureBtn" class="btn sehati-btn-soft px-4 py-2 d-inline-flex align-items-center gap-2">
            <span>&#8635;</span>
            <span id="remeasureLabel">Ukur Ulang Tensimeter</span>
        </button>

        <button type="button" id="nextStepBtn" class="btn sehati-btn-primary px-4 py-3 rounded-pill d-inline-flex align-items-center gap-2">
            <span id="nextStepLabel">Simpan &amp; Lanjutkan ke Pemeriksaan Oksimeter</span>
            <span aria-hidden="true">&rarr;</span>
        </button>
    </div>
</div>

@push('styles')
<style>
    .step-tab-btn {
        background-color: #EEF7F5;
        color: #163E3A;
        border: 1px solid #D5EAE5;
        transition: all 0.18s ease;
    }
    .step-tab-btn .step-num-badge {
        background-color: #D5ECE7;
        color: #0B4F4A;
    }
    .step-tab-btn.active {
        background-color: #0B4F4A !important;
        color: #FFFFFF !important;
        border-color: #0B4F4A !important;
    }
    .step-tab-btn.active .step-num-badge {
        background-color: #FFFFFF;
        color: #0B4F4A;
    }
    .tool-level-btn.active {
        outline: 2px solid #0B4F4A;
        z-index: 2;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    let currentStep = 1;
    const validateUrl = "{{ route('warga.screening.validate') }}";
    const errorBaseUrl = "{{ route('warga.screening.error') }}";

    const deviceInfoMap = {
        1: { key: 'tensimeter', param: 'Tensimeter Digital (TD)', device: 'Omron HEM-7156 Bluetooth' },
        2: { key: 'oksimeter', param: 'Oksimeter Digital (SpO₂)', device: 'Pulse Oximeter Fingertip' },
        3: { key: 'termometer', param: 'Termometer Inframerah (°C)', device: 'Non-Contact Infrared Sensor' },
        4: { key: 'antropometri', param: 'Timbangan & Tinggi Badan', device: 'Load Cell & Ultrasonic Stadiometer' }
    };

    const toolState = {
        tensimeter: 'kuning',
        oksimeter: 'hijau',
        termometer: 'hijau',
        antropometri: 'hijau'
    };

    const toolData = {
        tensimeter: {
            hijau: { bp: '118 / 76', pulse: '78', pill: 'NORMAL (HIJAU)', bg: '#D1FADF', color: '#027A48', title: 'Tekanan darah dalam batas normal', desc: 'Tekanan darah 118/76 mmHg tergolong optimal.' },
            kuning: { bp: '148 / 95', pulse: '96', pill: 'TENSI MENINGKAT (KUNING)', bg: '#FEF0C7', color: '#B54708', title: 'Tekanan darah meningkat', desc: 'Tekanan darah 148/95 mmHg perlu ditinjau tenaga kesehatan saat telemedisin.' },
            merah: { bp: '182 / 112', pulse: '122', pill: 'HIPERTENSI KRISIS (MERAH)', bg: '#FEE4E2', color: '#B42318', title: 'Peringatan: Tekanan darah sangat tinggi', desc: 'Tekanan darah 182/112 mmHg memerlukan penanganan segera oleh kader dan rujukan fasilitas kesehatan.' }
        },
        oksimeter: {
            hijau: { spo2: '98', pulse: '82', pill: 'OPTIMAL (HIJAU)', bg: '#D1FADF', color: '#027A48', desc: 'Saturasi oksigen 98% dan denyut nadi 82 bpm berada pada rentang normal.' },
            kuning: { spo2: '93', pulse: '105', pill: 'PERLU TINJAUAN (KUNING)', bg: '#FEF0C7', color: '#B54708', desc: 'Saturasi oksigen 93% dan denyut nadi 105 bpm memerlukan pemantauan dokter.' },
            merah: { spo2: '88', pulse: '128', pill: 'HIPOKSIA / KRITIS (MERAH)', bg: '#FEE4E2', color: '#B42318', desc: 'Saturasi oksigen rendah (88%) dan takikardia berat membutuhkan tindakan segera.' }
        },
        termometer: {
            hijau: { temp: '36.6', pill: '• AFEBRIS (NORMAL)', bg: '#D1FADF', color: '#027A48', desc: 'Suhu tubuh 36.6 °C tergolong normal (afebris).' },
            kuning: { temp: '37.8', pill: '• SUBFEBRIS (KUNING)', bg: '#FEF0C7', color: '#B54708', desc: 'Suhu tubuh 37.8 °C sedikit meningkat, disarankan evaluasi dokter.' },
            merah: { temp: '39.1', pill: '• DEMAM TINGGI (MERAH)', bg: '#FEE4E2', color: '#B42318', desc: 'Suhu tubuh tinggi 39.1 °C membutuhkan penanganan medis segera.' }
        },
        antropometri: {
            hijau: { weight: '55.0', height: '158', bmi: '22.0', pill: 'Rentang Normal (18,5 – 24,9)', bg: '#D1FADF', color: '#027A48' },
            kuning: { weight: '62.4', height: '156', bmi: '25.6', pill: 'Kelebihan BB Ringan (Kuning)', bg: '#FEF0C7', color: '#B54708' },
            merah: { weight: '92.0', height: '155', bmi: '38.3', pill: 'Obesitas Risiko Tinggi (Merah)', bg: '#FEE4E2', color: '#B42318' }
        }
    };

    const priorityRank = { hijau: 1, kuning: 2, merah: 3 };

    function recomputeAndSaveAll() {
        const complaints = JSON.parse(sessionStorage.getItem('sehati_complaints') || '{}');
        const hasRedFlag = Boolean(complaints.hasDanger);

        let worstLevel = hasRedFlag ? 'merah' : 'hijau';
        Object.values(toolState).forEach(lvl => {
            if (priorityRank[lvl] > priorityRank[worstLevel]) {
                worstLevel = lvl;
            }
        });

        const tData = toolData.tensimeter[toolState.tensimeter];
        const oData = toolData.oksimeter[toolState.oksimeter];
        const sData = toolData.termometer[toolState.termometer];
        const aData = toolData.antropometri[toolState.antropometri];

        sessionStorage.setItem('sehati_ews_level', worstLevel);
        sessionStorage.setItem('sehati_tool_levels', JSON.stringify(toolState));
        sessionStorage.setItem('sehati_vitals', JSON.stringify({
            level: worstLevel,
            bp: tData.bp,
            spo2: oData.spo2,
            pulse: Math.max(Number(tData.pulse), Number(oData.pulse)).toString(),
            temp: sData.temp,
            weight: aData.weight,
            height: aData.height,
            bmi: aData.bmi
        }));

        document.getElementById('bpValueDisplay').textContent = tData.bp;
        document.getElementById('bpPulseDisplay').textContent = tData.pulse;
        const bpPill = document.getElementById('bpStatusPill');
        bpPill.textContent = tData.pill;
        bpPill.style.backgroundColor = tData.bg;
        bpPill.style.color = tData.color;
        document.getElementById('bpBannerTitle').textContent = tData.title;
        document.getElementById('bpBannerDesc').textContent = tData.desc;

        document.getElementById('spo2ValueDisplay').textContent = oData.spo2;
        const spo2Pill = document.getElementById('spo2StatusPill');
        spo2Pill.textContent = oData.pill;
        spo2Pill.style.backgroundColor = oData.bg;
        spo2Pill.style.color = oData.color;
        document.getElementById('pulseValueDisplay2').textContent = oData.pulse;
        const pPill2 = document.getElementById('pulseStatusPill2');
        pPill2.textContent = oData.pill;
        pPill2.style.backgroundColor = oData.bg;
        pPill2.style.color = oData.color;
        document.getElementById('oxiBannerDesc').textContent = oData.desc;

        document.getElementById('tempValueDisplay').textContent = sData.temp;
        const tempPill = document.getElementById('tempStatusPill');
        tempPill.textContent = sData.pill;
        tempPill.style.backgroundColor = sData.bg;
        tempPill.style.color = sData.color;
        document.getElementById('tempBannerDesc').textContent = sData.desc;

        document.getElementById('weightValueDisplay').textContent = aData.weight;
        document.getElementById('heightValueDisplay').textContent = aData.height;
        document.getElementById('bmiValueDisplay').innerHTML = `${aData.bmi} kg/m&sup2;`;
        const bmiPill = document.getElementById('bmiStatusPill');
        bmiPill.textContent = aData.pill;
        bmiPill.style.backgroundColor = aData.bg;
        bmiPill.style.color = aData.color;

        const badgeStyle = {
            hijau: { label: 'Hijau', bg: '#D1FADF', color: '#027A48' },
            kuning: { label: 'Kuning', bg: '#FEF0C7', color: '#B54708' },
            merah: { label: 'Merah', bg: '#FEE4E2', color: '#B42318' }
        };
        ['tensimeter', 'oksimeter', 'termometer', 'antropometri'].forEach((k, idx) => {
            const b = document.getElementById(`devBadge${idx + 1}`);
            const st = badgeStyle[toolState[k]];
            b.textContent = st.label;
            b.style.backgroundColor = st.bg;
            b.style.color = st.color;
        });

        const box = document.getElementById('ewsLiveSummaryBox');
        const badge = document.getElementById('ewsLiveBadge');
        const reason = document.getElementById('ewsLiveReason');
        if (worstLevel === 'merah') {
            box.style.backgroundColor = '#FCEEEE';
            box.style.borderColor = '#F3B4B4';
            badge.style.backgroundColor = '#B42318';
            badge.textContent = 'MERAH (DARURAT)';
            reason.style.color = '#7A1414';
            reason.innerHTML = 'Aturan keselamatan aktif: terdapat minimal 1 parameter kritis (Merah) &rarr; Kategori akhir otomatis <strong>Merah</strong>.';
        } else if (worstLevel === 'kuning') {
            box.style.backgroundColor = '#FEF7E6';
            box.style.borderColor = '#F5D08A';
            badge.style.backgroundColor = '#D97706';
            badge.textContent = 'KUNING (WASPADA)';
            reason.style.color = '#78350F';
            reason.innerHTML = 'Aturan keselamatan aktif: minimal 1 parameter berstatus Kuning &rarr; Kategori akhir otomatis <strong>Kuning</strong>.';
        } else {
            box.style.backgroundColor = '#E7F4F1';
            box.style.borderColor = '#B5D5CE';
            badge.style.backgroundColor = '#0D655D';
            badge.textContent = 'HIJAU (NORMAL)';
            reason.style.color = '#0B4F4A';
            reason.innerHTML = 'Seluruh 4 alat berada pada batas normal &rarr; Kategori akhir <strong>Hijau</strong>.';
        }
    }

    document.querySelectorAll('.tool-level-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tool = btn.dataset.tool;
            const lvl = btn.dataset.lvl;
            toolState[tool] = lvl;

            document.querySelectorAll(`.tool-level-btn[data-tool="${tool}"]`).forEach(b => {
                b.classList.toggle('active', b.dataset.lvl === lvl);
            });
            recomputeAndSaveAll();
        });
    });

    const stepMeta = {
        1: { remeasure: 'Ukur Ulang Tensimeter', next: 'Simpan & Lanjutkan ke Pemeriksaan Oksimeter' },
        2: { remeasure: 'Ukur Ulang Oximeter', next: 'Simpan & Lanjutkan ke Pemeriksaan Termometer' },
        3: { remeasure: 'Ukur Ulang Termometer', next: 'Simpan & Lanjutkan ke Pemeriksaan Berat & Tinggi' },
        4: { remeasure: 'Ukur Ulang Tinggi dan Berat', next: 'Selesai & Validasi Hasil Pengukuran' }
    };

    function goToStep(step) {
        currentStep = step;
        const activeDev = deviceInfoMap[step];
        sessionStorage.setItem('sehati_error_device', JSON.stringify(activeDev));
        document.getElementById('reportSensorLink').href = `${errorBaseUrl}?alat=${activeDev.key}`;

        for (let i = 1; i <= 4; i++) {
            document.getElementById(`stepPanel${i}`).classList.toggle('d-none', i !== step);
        }
        document.querySelectorAll('.step-tab-btn').forEach(btn => {
            btn.classList.toggle('active', Number(btn.dataset.step) === step);
        });
        document.querySelectorAll('.device-card').forEach(card => {
            card.style.backgroundColor = Number(card.dataset.dev) === step ? '#E7F4F1' : '#F7FCFB';
        });

        document.getElementById('remeasureLabel').textContent = stepMeta[step].remeasure;
        document.getElementById('nextStepLabel').textContent = stepMeta[step].next;
    }

    document.querySelectorAll('.step-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => goToStep(Number(btn.dataset.step)));
    });

    document.getElementById('remeasureBtn').addEventListener('click', () => {
        const lbl = document.getElementById('remeasureLabel');
        const orig = lbl.textContent;
        lbl.textContent = 'Mengambil Ulang Pembacaan Sensor...';
        setTimeout(() => { lbl.textContent = orig; }, 650);
    });

    document.getElementById('nextStepBtn').addEventListener('click', () => {
        if (currentStep < 4) {
            goToStep(currentStep + 1);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            window.location.href = validateUrl;
        }
    });

    recomputeAndSaveAll();
    goToStep(1);
});
</script>
@endpush
@endsection