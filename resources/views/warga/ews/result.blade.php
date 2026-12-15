{{-- Rahmadevi: W13; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@php
    $syncStatusUrl = \Illuminate\Support\Facades\Route::has('warga.sync.status')
        ? route('warga.sync.status')
        : url('/warga/sync/status');

    $doctorStatusUrl = \Illuminate\Support\Facades\Route::has('warga.doctor.status')
        ? route('warga.doctor.status')
        : url('/warga/doctor/status');

    $telemedChooseUrl = \Illuminate\Support\Facades\Route::has('warga.telemedicine.choose')
        ? route('warga.telemedicine.choose')
        : url('/warga/telemedicine/choose');

    $emergencyHelpUrl = \Illuminate\Support\Facades\Route::has('warga.emergency.help')
        ? route('warga.emergency.help')
        : url('/warga/emergency/help');

    $finishUrl = \Illuminate\Support\Facades\Route::has('warga.screening.finish')
        ? route('warga.screening.finish')
        : (\Illuminate\Support\Facades\Route::has('warga.screening.done') ? route('warga.screening.done') : url('/warga/screening/finish'));
@endphp

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Switcher Cepat Kategori EWS + Indikator Tahap --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="btn-group btn-group-sm" role="group" aria-label="Kategori EWS">
            <button type="button" class="btn fw-semibold ews-switch-btn" data-level="hijau" style="background-color: #D1FADF; color: #027A48; min-height: auto;">Kategori Hijau</button>
            <button type="button" class="btn fw-semibold ews-switch-btn" data-level="kuning" style="background-color: #FEF0C7; color: #B54708; min-height: auto;">Kategori Kuning</button>
            <button type="button" class="btn fw-semibold ews-switch-btn" data-level="merah" style="background-color: #FEE4E2; color: #B42318; min-height: auto;">Kategori Merah</button>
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
    <div id="ewsHeroBanner" class="rounded-4 p-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1.5px solid #B5D5CE;">
        <div class="d-flex align-items-start gap-3">
            <div id="ewsHeroIcon" class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-white fw-bold fs-4" style="width: 54px; height: 54px; background-color: #0D655D;">
                &#10003;
            </div>
            <div>
                <div id="ewsSubTag" class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;">
                    HASIL SKRINING KESEHATAN &bull; EWS Level: Normal
                </div>
                <h1 id="ewsMainTitle" class="h2 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">
                    Hasil Skrining: Kategori Hijau
                </h1>
                <p id="ewsMainDesc" class="small mb-2" style="color: #2E4B48; max-width: 540px; line-height: 1.5;">
                    Berdasarkan hasil pemeriksaan saat ini, tidak ditemukan indikator yang memerlukan tindak lanjut segera. Tetap jaga kesehatan dan lakukan pemeriksaan rutin.
                </p>
                <div id="ewsFootNote" class="fw-semibold" style="font-size: 0.72rem; color: #0D655D;">
                    &#10003; Pemeriksaan selesai diproses dan tervalidasi oleh sistem SEHATI.
                </div>
            </div>
        </div>

        <div class="d-flex flex-column align-items-end gap-2 ms-auto">
            <span id="ewsRiskBadge" class="badge rounded-pill px-4 py-2 fw-bold" style="background-color: #0D655D; color: #FFFFFF; font-size: 0.78rem;">
                &#10003; RISIKO RENDAH
            </span>
            <x-sehati-logo :height="68" class="d-none d-md-block" />
        </div>
    </div>

    {{-- Strip Identitas Pasien --}}
    <div class="bg-white rounded-4 px-4 py-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="border: 1px solid #DCEBE8;">
        <div class="d-flex flex-wrap align-items-center gap-4">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: #E7F4F1; color: #0D655D;">&#128100;</div>
                <div>
                    <div class="text-muted" style="font-size: 0.66rem;">Nama Pasien</div>
                    <div class="fw-bold small" style="color: #0B4F4A;">Siti Aminah</div>
                </div>
            </div>
            <div class="border-start ps-3">
                <div class="text-muted" style="font-size: 0.66rem;">Usia</div>
                <div class="fw-bold small" style="color: #0B4F4A;">58 Tahun</div>
            </div>
            <div class="border-start ps-3">
                <div class="text-muted" style="font-size: 0.66rem;">Jenis Kelamin</div>
                <div class="fw-bold small" style="color: #0B4F4A;">Perempuan</div>
            </div>
            <div class="border-start ps-3">
                <div class="text-muted" style="font-size: 0.66rem;">ID Pemeriksaan</div>
                <span class="badge rounded-2 font-monospace" style="background-color: #E7F4F1; color: #0B4F4A;">RES-20261008-01</span>
            </div>
            <div class="border-start ps-3">
                <div class="text-muted" style="font-size: 0.66rem;">Tanggal Pemeriksaan</div>
                <div class="fw-bold small" style="color: #0B4F4A;">08 Oktober 2026</div>
            </div>
        </div>
        <span class="badge rounded-pill px-3 py-2" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.72rem;">
            &#10003; Data Terverifikasi
        </span>
    </div>

    {{-- Ringkasan 6 Parameter Klinis --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Ringkasan Hasil Pengukuran</h2>
            <small class="text-secondary">Berikut adalah 6 parameter klinis yang diproses secara otomatis oleh sensor telemedisin SEHATI.</small>
        </div>
        <span id="paramSummaryBadge" class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.72rem;">&#10003; 6/6 Parameter Normal</span>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Tekanan Darah</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Tensimeter Digital Manset</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resBp" class="fw-bold fs-2" style="color: #0B4F4A;">120/80</span> <small class="text-secondary">mmHg</small></div>
                    <span id="resBpTag" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">&bull; Normal</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Saturasi Oksigen (SpO<sub>2</sub>)</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Pulse Oximeter Fingerclip</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resSpo2" class="fw-bold fs-2" style="color: #0B4F4A;">98</span> <small class="text-secondary">%</small></div>
                    <span id="resSpo2Tag" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">&bull; Optimal</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Denyut Nadi</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Pulse Oximeter Optical</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resPulse" class="fw-bold fs-2" style="color: #0B4F4A;">78</span> <small class="text-secondary">BPM</small></div>
                    <span id="resPulseTag" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">&bull; Normal</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Suhu Tubuh</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Infrared Thermal Sensor</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resTemp" class="fw-bold fs-2" style="color: #0B4F4A;">36,5</span> <small class="text-secondary">&deg;C</small></div>
                    <span id="resTempTag" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">&bull; Normal</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Berat Badan</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Digital Precision Scale</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resWeight" class="fw-bold fs-2" style="color: #0B4F4A;">55,0</span> <small class="text-secondary">kg</small></div>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #F4F7F6; color: #4A6360;">Tercatat</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small" style="color: #0B4F4A;">Tinggi Badan</div>
                <div class="text-secondary mb-3" style="font-size: 0.7rem;">Ultrasonic Height Stadiometer</div>
                <div class="d-flex justify-content-between align-items-center">
                    <div><span id="resHeight" class="fw-bold fs-2" style="color: #0B4F4A;">158</span> <small class="text-secondary">cm</small></div>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #F4F7F6; color: #4A6360;">Tercatat</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Strip IMT --}}
    <div class="bg-white rounded-4 p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border: 1px solid #DCEBE8;">
        <div class="small">
            <strong style="color: #0B4F4A;">Indeks Massa Tubuh (IMT): <span id="resBmi">22,0 kg/m&sup2;</span></strong>
            <span class="text-secondary"> — Dihitung secara otomatis berdasarkan berat dan tinggi badan.</span>
        </div>
        <span id="resBmiTag" class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D;">&#10003; Rentang Normal (18,5 – 24,9)</span>
    </div>

    {{-- Interpretasi & Anjuran / Tindakan Wajib --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="bg-white rounded-4 p-4 h-100 d-flex flex-column justify-content-between" style="border: 1px solid #E3ECEA;">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h6 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Interpretasi Hasil Skrining</h3>
                        <span id="interpCategoryBadge" class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D;">Kategori Hijau</span>
                    </div>
                    <p id="interpDesc" class="small text-secondary mb-3" style="line-height: 1.6;">
                        Hasil pengukuran berada dalam kategori skrining rutin. Kondisi tanda vital menunjukkan stabilitas fisiologis yang baik tanpa tanda kegawatdaruratan.
                    </p>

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
                                <div>Status: <strong style="color: #B42318;">Respons Segera</strong></div>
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
                    <div id="followUpList" class="d-flex flex-column gap-2"></div>

                    {{-- Peringatan Tambahan Khusus Kategori Merah (sesuai W18M) --}}
                    <div id="redUrgentAlert" class="p-3 rounded-3 mt-3 d-none small" style="background-color: #FCEEEE; border: 1px solid #F3B4B4; color: #991B1B; font-size: 0.73rem;">
                        &#9888; Jangan menunda pertolongan hanya untuk menunggu koneksi internet, video konsultasi, atau respons sistem.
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
        <a href="{{ $syncStatusUrl }}" class="btn bg-white border px-4 py-2 rounded-3 fw-semibold small" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
            &#128190; Lihat Status Penyimpanan
        </a>

        <div class="d-flex flex-wrap gap-2">
            <a id="secondaryActionBtn" href="{{ $telemedChooseUrl }}" class="btn sehati-btn-soft px-4 py-3 rounded-3">
                &#129658; Konsultasi Dokter
            </a>
            <a id="primaryActionBtn" href="{{ $doctorStatusUrl }}" class="btn sehati-btn-primary px-4 py-3 rounded-3">
                &#128101; Koordinasi Peninjauan
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const complaintsData = JSON.parse(sessionStorage.getItem('sehati_complaints') || 'null');
    const complaintSuffix = complaintsData && complaintsData.primary
        ? ` Keluhan tercatat: ${complaintsData.primary} (${complaintsData.duration}, tingkat ${complaintsData.severity}).`
        : '';

    const scenarios = {
        hijau: {
            heroBg: '#E7F4F1',
            heroBorder: '#B5D5CE',
            iconBg: '#0D655D',
            iconChar: '✓',
            subTag: 'HASIL SKRINING KESEHATAN • EWS Level: Normal',
            title: 'Hasil Skrining: Kategori Hijau',
            titleColor: '#0B4F4A',
            desc: 'Berdasarkan hasil pemeriksaan saat ini, tidak ditemukan indikator yang memerlukan tindak lanjut segera. Tetap jaga kesehatan dan lakukan pemeriksaan rutin.',
            footNote: '✓ Pemeriksaan selesai diproses dan tervalidasi oleh sistem SEHATI.',
            footColor: '#0D655D',
            riskBadge: '✓ RISIKO RENDAH',
            riskBg: '#0D655D',
            paramBadge: '✓ 6/6 Parameter Normal',
            paramBg: '#E7F4F1',
            paramColor: '#0D655D',
            bp: '120/80', bpTag: '• Normal', bpTagBg: '#E7F4F1', bpTagColor: '#0D655D',
            spo2: '98', spo2Tag: '• Optimal',
            pulse: '78', pulseTag: '• Normal', pulseTagBg: '#E7F4F1', pulseTagColor: '#0D655D',
            temp: '36,5', tempTag: '• Normal',
            weight: '55,0', height: '158', bmi: '22,0 kg/m²', bmiTag: '✓ Rentang Normal (18,5 – 24,9)',
            interpBadge: 'Kategori Hijau',
            interpDesc: 'Hasil pengukuran berada dalam kategori skrining rutin. Kondisi tanda vital menunjukkan stabilitas fisiologis yang baik tanpa tanda kegawatdaruratan.' + complaintSuffix,
            rightTitle: 'Anjuran Tindak Lanjut Mandiri',
            numbered: false,
            steps: [
                'Lakukan pemeriksaan kesehatan secara rutin setiap bulan di Posyandu terdekat.',
                'Pertahankan pola makan bergizi seimbang, cukup hidrasi air putih, dan aktivitas fisik ringan harian.',
                'Segera konsultasikan kepada tenaga kesehatan atau Puskesmas jika muncul keluhan fisik yang tidak lazim.'
            ],
secondaryLabel: '🩺 Konsultasi Dokter',
            secondaryUrl: "{{ route('warga.telemedicine.choose') }}",
            primaryLabel: '👥 Koordinasi Peninjauan',
            primaryUrl: "{{ route('warga.review.status') }}"
        },
        kuning: {
            heroBg: '#FEF7E6',
            heroBorder: '#F5D08A',
            iconBg: '#D97706',
            iconChar: '!',
            subTag: 'HASIL SKRINING KESEHATAN • EWS Level: Kuning (Waspada)',
            title: 'Hasil Skrining: Kategori Kuning',
            titleColor: '#92400E',
            desc: 'Terdapat hasil pemeriksaan yang memerlukan perhatian lebih lanjut. Disarankan melakukan peninjauan oleh tenaga kesehatan.',
            footNote: 'ⓘ SEHATI mendeteksi indikator yang perlu ditindaklanjuti sesuai hasil pemeriksaan.',
            footColor: '#B45309',
            riskBadge: '📋 PERLU PENINJAUAN',
            riskBg: '#D97706',
            paramBadge: 'ⓘ Parameter pemicu mengikuti hasil pengukuran EWS.',
            paramBg: '#FEF7E6',
            paramColor: '#B45309',
            bp: '148/95', bpTag: '• Perlu Peninjauan', bpTagBg: '#FEF0C7', bpTagColor: '#B54708',
            spo2: '96', spo2Tag: '• Optimal',
            pulse: '105', pulseTag: '• Perlu Peninjauan', pulseTagBg: '#FEF0C7', pulseTagColor: '#B54708',
            temp: '36,8', tempTag: '• Terukur',
            weight: '62,4', height: '156', bmi: '25,6 kg/m²', bmiTag: '✓ Di atas rentang acuan (18,5–24,9)',
            interpBadge: 'Kategori Kuning — Perlu Peninjauan',
            interpDesc: 'Hasil skrining menunjukkan adanya indikator yang perlu diperhatikan lebih lanjut. Peninjauan oleh kader dan tenaga kesehatan diperlukan untuk menentukan langkah berikutnya.' + complaintSuffix,
            rightTitle: 'Anjuran Tindak Lanjut Mandiri',
            numbered: false,
            steps: [
                'Hubungi kader Posyandu untuk membantu koordinasi peninjauan hasil pemeriksaan.',
                'Lakukan konsultasi dengan tenaga kesehatan untuk mengevaluasi parameter yang memerlukan perhatian.',
                'Ikuti arahan pemeriksaan lanjutan sesuai hasil penilaian tenaga kesehatan.'
            ],
            secondaryLabel: '🩺 Konsultasi Dokter',
            secondaryUrl: "{{ $telemedChooseUrl }}",
            primaryLabel: '👥 Koordinasi Peninjauan (Status Dokter)',
            primaryUrl: "{{ $doctorStatusUrl }}"
        },
        merah: {
            heroBg: '#FCEEEE',
            heroBorder: '#F3B4B4',
            iconBg: '#991B1B',
            iconChar: '▲',
            subTag: 'HASIL SKRINING KESEHATAN • EWS Level: Merah (Kritis)',
            title: 'Hasil Skrining: Kategori Merah',
            titleColor: '#7F1D1D',
            desc: 'Hasil pemeriksaan menunjukkan indikator risiko kritis berdasarkan skenario EWS. Diperlukan respons segera dari kader dan tenaga kesehatan.',
            footNote: '⚠ Jangan menunda pertolongan untuk menunggu proses konsultasi daring.',
            footColor: '#991B1B',
            riskBadge: '✱ MEMERLUKAN BANTUAN SEGERA',
            riskBg: '#991B1B',
            paramBadge: 'ⓘ Parameter pemicu mengikuti hasil pengukuran EWS.',
            paramBg: '#FCEEEE',
            paramColor: '#991B1B',
            bp: '185/115', bpTag: '• Perlu Bantuan Segera', bpTagBg: '#FEE4E2', bpTagColor: '#B42318',
            spo2: '89', spo2Tag: '• Saturasi Rendah',
            pulse: '112', pulseTag: '• Perlu Peninjauan', pulseTagBg: '#FEE4E2', pulseTagColor: '#B42318',
            temp: '38,9', tempTag: '• Demam Tinggi',
            weight: '62,4', height: '156', bmi: '25,6 kg/m²', bmiTag: '✓ Di atas rentang acuan (18,5–24,9)',
            interpBadge: 'Kategori Merah — Bantuan Segera',
            interpDesc: 'Sistem mengidentifikasi indikator risiko kritis berdasarkan hasil pemeriksaan. Diperlukan respons segera dan penilaian langsung oleh tenaga kesehatan.' + complaintSuffix,
            rightTitle: '✱ Tindakan yang Harus Dilakukan',
            numbered: true,
            steps: [
                'Segera hubungi kader Posyandu untuk membantu koordinasi pertolongan.',
                'Lakukan penilaian langsung oleh tenaga kesehatan sesuai prosedur kegawatdaruratan.',
                'Jika terdapat tanda bahaya atau kondisi memburuk, segera hubungi layanan kegawatdaruratan atau fasilitas kesehatan terdekat.'
            ],
            secondaryLabel: '👥 Koordinasi dengan Kader',
            secondaryUrl: "{{ $emergencyHelpUrl }}",
            primaryLabel: '✱ Minta Bantuan Segera',
            primaryUrl: "{{ $emergencyHelpUrl }}"
        }
    };

    function applySavedToolValues() {
        const savedVitals = JSON.parse(sessionStorage.getItem('sehati_vitals') || 'null');
        const savedTools = JSON.parse(sessionStorage.getItem('sehati_tool_levels') || 'null');
        if (!savedVitals || !savedTools) return;

        const tagMap = {
            hijau: { text: '• Normal', bg: '#E7F4F1', color: '#0D655D' },
            kuning: { text: '• Perlu Peninjauan', bg: '#FEF0C7', color: '#B54708' },
            merah: { text: '• Perlu Bantuan Segera', bg: '#FEE4E2', color: '#B42318' }
        };

        document.getElementById('resBp').textContent = savedVitals.bp.replace(/\s+/g, '');
        const bpT = tagMap[savedTools.tensimeter] || tagMap.hijau;
        const bpTagEl = document.getElementById('resBpTag');
        bpTagEl.textContent = bpT.text;
        bpTagEl.style.backgroundColor = bpT.bg;
        bpTagEl.style.color = bpT.color;

        document.getElementById('resSpo2').textContent = savedVitals.spo2;
        const oxT = tagMap[savedTools.oksimeter] || tagMap.hijau;
        const spo2TagEl = document.getElementById('resSpo2Tag');
        spo2TagEl.textContent = savedTools.oksimeter === 'merah' ? '• Saturasi Rendah' : (savedTools.oksimeter === 'kuning' ? '• Perlu Peninjauan' : '• Optimal');
        spo2TagEl.style.backgroundColor = oxT.bg;
        spo2TagEl.style.color = oxT.color;

        document.getElementById('resPulse').textContent = savedVitals.pulse;
        const pTagEl = document.getElementById('resPulseTag');
        pTagEl.textContent = oxT.text;
        pTagEl.style.backgroundColor = oxT.bg;
        pTagEl.style.color = oxT.color;

        document.getElementById('resTemp').textContent = savedVitals.temp.replace('.', ',');
        const tmT = tagMap[savedTools.termometer] || tagMap.hijau;
        const tempTagEl = document.getElementById('resTempTag');
        tempTagEl.textContent = tmT.text;
        tempTagEl.style.backgroundColor = tmT.bg;
        tempTagEl.style.color = tmT.color;

        document.getElementById('resWeight').textContent = savedVitals.weight.replace('.', ',');
        document.getElementById('resHeight').textContent = savedVitals.height;
        document.getElementById('resBmi').innerHTML = `${savedVitals.bmi.replace('.', ',')} kg/m&sup2;`;

        const antT = tagMap[savedTools.antropometri] || tagMap.hijau;
        const bmiTagEl = document.getElementById('resBmiTag');
        bmiTagEl.textContent = savedTools.antropometri === 'merah'
            ? 'Obesitas Risiko Tinggi'
            : (savedTools.antropometri === 'kuning' ? '✓ Di atas rentang acuan (18,5–24,9)' : '✓ Rentang Normal (18,5 – 24,9)');
        bmiTagEl.style.backgroundColor = antT.bg;
        bmiTagEl.style.color = antT.color;
    }

    function renderEws(levelKey, useSavedTools = false) {
        const s = scenarios[levelKey] || scenarios.kuning;
        sessionStorage.setItem('sehati_ews_level', levelKey);

        const hero = document.getElementById('ewsHeroBanner');
        hero.style.backgroundColor = s.heroBg;
        hero.style.borderColor = s.heroBorder;

        const icon = document.getElementById('ewsHeroIcon');
        icon.style.backgroundColor = s.iconBg;
        icon.textContent = s.iconChar;

        document.getElementById('ewsSubTag').textContent = s.subTag;
        document.getElementById('ewsSubTag').style.color = s.iconBg;
        document.getElementById('ewsMainTitle').textContent = s.title;
        document.getElementById('ewsMainTitle').style.color = s.titleColor;
        document.getElementById('ewsMainDesc').textContent = s.desc;
        document.getElementById('ewsFootNote').textContent = s.footNote;
        document.getElementById('ewsFootNote').style.color = s.footColor;

        const rBadge = document.getElementById('ewsRiskBadge');
        rBadge.textContent = s.riskBadge;
        rBadge.style.backgroundColor = s.riskBg;

        const pSummary = document.getElementById('paramSummaryBadge');
        pSummary.textContent = s.paramBadge;
        pSummary.style.backgroundColor = s.paramBg;
        pSummary.style.color = s.paramColor;

        document.getElementById('resBp').textContent = s.bp;
        const bpTag = document.getElementById('resBpTag');
        bpTag.textContent = s.bpTag;
        bpTag.style.backgroundColor = s.bpTagBg;
        bpTag.style.color = s.bpTagColor;

        document.getElementById('resSpo2').textContent = s.spo2;
        document.getElementById('resSpo2Tag').textContent = s.spo2Tag;
        document.getElementById('resPulse').textContent = s.pulse;
        const pTag = document.getElementById('resPulseTag');
        pTag.textContent = s.pulseTag;
        pTag.style.backgroundColor = s.pulseTagBg;
        pTag.style.color = s.pulseTagColor;

        document.getElementById('resTemp').textContent = s.temp;
        document.getElementById('resTempTag').textContent = s.tempTag;
        document.getElementById('resWeight').textContent = s.weight;
        document.getElementById('resHeight').textContent = s.height;
        document.getElementById('resBmi').textContent = s.bmi;
        document.getElementById('resBmiTag').textContent = s.bmiTag;

        const iBadge = document.getElementById('interpCategoryBadge');
        iBadge.textContent = s.interpBadge;
        iBadge.style.backgroundColor = s.heroBg;
        iBadge.style.color = s.iconBg;
        document.getElementById('interpDesc').textContent = s.interpDesc;

        document.getElementById('redCoordinationBox').classList.toggle('d-none', levelKey !== 'merah');
        document.getElementById('redUrgentAlert').classList.toggle('d-none', levelKey !== 'merah');
        document.getElementById('rightPanelFooter').classList.toggle('d-none', levelKey === 'merah');

        const rightTitle = document.getElementById('rightPanelTitle');
        rightTitle.textContent = s.rightTitle;
        rightTitle.style.color = levelKey === 'merah' ? '#991B1B' : '#0B4F4A';

        const listEl = document.getElementById('followUpList');
        listEl.innerHTML = s.steps.map((txt, idx) => {
            if (s.numbered) {
                return `
                    <div class="p-3 rounded-3 d-flex align-items-start gap-2 small" style="background-color: #FDF6F6; color: #3A2222;">
                        <span class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0 mt-1" style="width: 20px; height: 20px; background-color: #991B1B; font-size: 0.68rem;">${idx + 1}</span>
                        <span>${txt}</span>
                    </div>
                `;
            }
            return `
                <div class="p-3 rounded-3 d-flex align-items-start gap-2 small" style="background-color: #F4FAF9; color: #2E4B48;">
                    <span class="fw-bold" style="color: ${s.iconBg};">&#10003;</span>
                    <span>${txt}</span>
                </div>
            `;
        }).join('');

        const secBtn = document.getElementById('secondaryActionBtn');
        secBtn.textContent = s.secondaryLabel;
        secBtn.href = s.secondaryUrl;

        const primBtn = document.getElementById('primaryActionBtn');
        primBtn.textContent = s.primaryLabel;
        primBtn.href = s.primaryUrl;
        primBtn.style.backgroundColor = levelKey === 'merah' ? '#991B1B' : '#0B4F4A';

        document.querySelectorAll('.ews-switch-btn').forEach(btn => {
            btn.style.outline = btn.dataset.level === levelKey ? '2px solid #0B4F4A' : 'none';
        });

        if (useSavedTools) {
            applySavedToolValues();
        }
    }

    document.querySelectorAll('.ews-switch-btn').forEach(btn => {
        btn.addEventListener('click', () => renderEws(btn.dataset.level, false));
    });

    const params = new URLSearchParams(window.location.search);
    const initialLevel = params.get('level') || sessionStorage.getItem('sehati_ews_level') || 'kuning';
    renderEws(initialLevel, true);
});
</script>
@endpush
@endsection