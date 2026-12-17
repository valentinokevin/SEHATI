{{-- Rahmadevi: W13; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div data-ews-screen class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Switcher Cepat Kategori EWS + Indikator Tahap --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex gap-2">
            <button data-ews-refresh type="button" class="btn sehati-btn-soft">Muat ulang hasil</button>
            <a data-leave-screening href="{{ route('warga.identity.choose') }}" class="btn sehati-btn-soft">Ke identifikasi warga</a>
        </div>
        <div class="d-inline-flex align-items-center gap-2">
            <span class="fw-bold text-uppercase" style="font-size: 0.68rem; color: #3A5653;">Tahap Pemeriksaan 5/5</span>
            <div class="d-flex gap-1">
                <?php for ($i = 0; $i < 5; $i++): ?>
                    <span class="rounded-pill" style="width: 16px; height: 6px; background-color: #0B4F4A;"></span>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    {{-- Banner Utama Hasil Skrining EWS (Dinamis Hijau / Kuning / Merah) --}}
    <div id="ewsHeroBanner" data-ews-panel class="rounded-4 p-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1.5px solid #B5D5CE;">
        <div class="d-flex align-items-start gap-3">
            <div id="ewsHeroIcon" class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-white fw-bold fs-4" style="width: 54px; height: 54px; background-color: #0D655D;">
                &#10003;
            </div>
            <div>
                <div id="ewsSubTag" class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;" data-ews-revision>—</div>
                <h1 id="ewsMainTitle" class="h2 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;" data-ews-title>Hasil Skrining</h1>
                <p id="ewsMainDesc" class="small mb-2" style="color: #2E4B48; max-width: 540px; line-height: 1.5;" data-ews-description>Memuat hasil pemeriksaan…</p>
                <div id="ewsFootNote" class="fw-semibold" style="font-size: 0.72rem; color: #0D655D;">Simulasi akademik</div>
            </div>
        </div>

        <div class="d-flex flex-column align-items-end gap-2 ms-auto">
            <span id="ewsRiskBadge" class="badge rounded-pill px-4 py-2 fw-bold" style="background-color: #0D655D; color: #FFFFFF; font-size: 0.78rem;" data-ews-level-label>—</span>
            <x-sehati-logo :height="68" class="d-none d-md-block" />
        </div>
    </div>

    <div class="bg-white rounded-4 px-4 py-3 mb-4 border d-flex flex-wrap gap-3">
        <span class="fw-bold">Pemeriksaan aktif</span><span data-visit-label class="text-secondary font-monospace"></span>
    </div>

    {{-- Ringkasan 6 Parameter Klinis --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Ringkasan Hasil Pengukuran</h2>
            <small class="text-secondary">Nilai berasal dari penilaian pemeriksaan ini.</small>
        </div>
        <span id="paramSummaryBadge" class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.72rem;" data-ews-summary>—</span>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Tekanan Darah</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Tensimeter Digital Manset</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resBp" class="fw-bold fs-2" style="color: #0B4F4A;" data-measurement="BP">—</span> <small class="text-secondary">mmHg</small></div>
                    <span id="resBpTag" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">—</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Saturasi Oksigen (SpO<sub>2</sub>)</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Pulse Oximeter Fingerclip</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resSpo2" class="fw-bold fs-2" style="color: #0B4F4A;" data-measurement="SPO2">—</span> <small class="text-secondary">%</small></div>
                    <span id="resSpo2Tag" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">—</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Denyut Nadi</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Pulse Oximeter Optical</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resPulse" class="fw-bold fs-2" style="color: #0B4F4A;" data-measurement="PULSE">—</span> <small class="text-secondary">BPM</small></div>
                    <span id="resPulseTag" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">—</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Suhu Tubuh</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Infrared Thermal Sensor</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resTemp" class="fw-bold fs-2" style="color: #0B4F4A;" data-measurement="TEMPERATURE">—</span> <small class="text-secondary">&deg;C</small></div>
                    <span id="resTempTag" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">—</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Berat Badan</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Digital Precision Scale</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resWeight" class="fw-bold fs-2" style="color: #0B4F4A;" data-measurement="WEIGHT">—</span> <small class="text-secondary">kg</small></div>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #F4F7F6; color: #4A6360;">Bukti pengukuran</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Tinggi Badan</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Ultrasonic Height Stadiometer</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resHeight" class="fw-bold fs-2" style="color: #0B4F4A;" data-measurement="HEIGHT">—</span> <small class="text-secondary">cm</small></div>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #F4F7F6; color: #4A6360;">Bukti pengukuran</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Strip IMT --}}
    <div class="bg-white rounded-4 p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border: 1px solid #DCEBE8;">
        <div class="small">
            <strong style="color: #0B4F4A;">Indeks Massa Tubuh (IMT): <span id="resBmi" data-measurement="BMI">—</span></strong>
            <span class="text-secondary"> — Dihitung secara otomatis berdasarkan berat dan tinggi badan.</span>
        </div>
        <span id="resBmiTag" class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D;">—</span>
    </div>

    {{-- Interpretasi & Anjuran / Tindakan Wajib --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="bg-white rounded-4 p-4 h-100 d-flex flex-column justify-content-between" style="border: 1px solid #E3ECEA;">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h6 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Interpretasi Hasil Skrining</h3>
                        <span id="interpCategoryBadge" class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D;" data-ews-completeness>—</span>
                    </div>
                    <p id="interpDesc" class="small text-secondary mb-3" style="line-height: 1.6;">Kategori dan temuan ditampilkan dari penilaian server.</p>

                    {{-- Box Koordinasi Bantuan Khusus Kategori Merah (sesuai W18M) --}}
                    <div id="redCoordinationBox" class="p-3 rounded-3 mb-3 d-none" style="background-color: #FEF7E6; border: 1px solid #F5D08A;">
                        <div class="fw-bold text-uppercase mb-2" style="font-size: 0.68rem; color: #B45309;">&#128203; Koordinasi Bantuan:</div>
                        <div class="row g-2 small" style="font-size: 0.74rem; color: #78350F;">
                            <div class="col-6">
                                <div>Pendamping: <strong>Kader Posyandu</strong></div>
                                <div>Tindak Lanjut: <strong>Faskes Terdekat</strong></div>
                            </div>
                            <div class="col-6">
                                <div>Lokasi: <strong>Posyandu Tempat Pemeriksaan</strong></div>
                                <div>Status: <strong style="color: #B42318;">Panduan tersedia; pengiriman bantuan belum aktif</strong></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="p-3 rounded-3 small" style="background-color: #F4FAF9; color: #4A6663; font-size: 0.72rem;">
                    &#9432; Hasil EWS merupakan instrumen skrining awal promotif-preventif di tingkat Posyandu, bukan pengganti diagnosa medis dokter spesialis.
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="bg-white rounded-4 p-4 h-100 d-flex flex-column justify-content-between" style="border: 1px solid #E3ECEA;">
                <div>
                    <h3 id="rightPanelTitle" class="h6 fw-bold font-serif-sehati mb-3" style="color: #0B4F4A;">Anjuran Tindak Lanjut Mandiri</h3>
                    <div id="followUpList" data-ews-findings class="d-flex flex-column gap-2"></div>

                    {{-- Peringatan Tambahan Khusus Kategori Merah (sesuai W18M) --}}
                    <div id="redUrgentAlert" data-ews-help hidden class="p-3 rounded-3 mt-3 small" style="background-color: #FCEEEE; border: 1px solid #F3B4B4; color: #991B1B; font-size: 0.73rem;">
                        &#9888; Hasil merah terakhir dikonfirmasi server. Segera minta bantuan petugas kios tanpa menunggu jaringan atau respons sistem.
                        <a class="d-inline-block ms-2 fw-bold" href="{{ route('warga.emergency.help') }}">Bantuan kios</a>
                    </div>
                </div>
                <div id="rightPanelFooter" class="d-flex justify-content-between align-items-center pt-3 mt-3 border-top text-secondary" style="font-size: 0.7rem;">
                    <span>&#9729; Sinkronisasi Data RME</span>
                    <span>SOP Kemenkes No. 43/2019</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <button type="button" disabled class="btn sehati-btn-soft">Status penyimpanan belum tersedia</button>

        <div class="d-flex flex-wrap gap-2">
            <a class="btn sehati-btn-soft" href="{{ route('warga.telemedicine.choose') }}">Lihat jadwal konsultasi</a>
            <button type="button" disabled class="btn sehati-btn-soft">Peninjauan belum tersedia</button>
        </div>
    </div>
</div>
@endsection
