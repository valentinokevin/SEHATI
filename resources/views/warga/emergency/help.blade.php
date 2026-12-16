{{-- Rahmadevi: W20; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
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
                <h1 class="h2 fw-bold font-serif-sehati mb-2" style="color: #7F1D1D;">Bantuan Segera Diperlukan</h1>
                <p class="small mb-2" style="color: #4A2323; max-width: 510px; line-height: 1.5;">
                    Hasil skrining menunjukkan indikator risiko kritis berdasarkan simulasi pemeriksaan EWS. Diperlukan respons langsung dari kader dan nakes.
                </p>
                <div class="fw-semibold" style="font-size: 0.72rem; color: #991B1B;">
                    &#33; Mode Simulasi Akademik: Fitur panggilan darurat pada layar ini adalah simulasi antarmuka (tidak terhubung ke layanan gawat darurat nyata).
                </div>
            </div>
        </div>

        <div class="text-md-end ms-auto">
            <span id="emergencyLevelBadge" class="badge rounded-pill px-4 py-2 fw-bold d-inline-block mb-1" style="background-color: #991B1B; color: #FFFFFF; font-size: 0.78rem;">
                &#10033; SIMULASI EWS MERAH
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

                <div class="row g-3 small">
                    <div class="col-4">
                        <div class="text-muted" style="font-size: 0.68rem;">Nama Pasien</div>
                        <div id="emPatientName" class="fw-bold" style="color: #0B4F4A;">Siti Aminah</div>
                        <div class="text-muted mt-2" style="font-size: 0.68rem;">Lokasi Posyandu</div>
                        <div class="fw-bold" style="color: #0B4F4A;">Melati Wangi III, Sukamaju</div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted" style="font-size: 0.68rem;">Usia &amp; Gender</div>
                        <div class="fw-bold" style="color: #0B4F4A;">58 Tahun &bull; Perempuan</div>
                        <div class="text-muted mt-2" style="font-size: 0.68rem;">Waktu Selesai Skrining</div>
                        <div id="emergencyTimeText" class="fw-bold" style="color: #0B4F4A;">Hari ini, 09:24 WIB</div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted" style="font-size: 0.68rem;">ID Registrasi Kiosk</div>
                        <div class="fw-bold font-monospace" style="color: #0B4F4A;">SH-2026-00142</div>
                        <div class="text-muted mt-2" style="font-size: 0.68rem;">Status Pengawasan</div>
                        <div class="fw-bold text-danger">&bull; Simulasi Respon Cepat</div>
                    </div>
                </div>
            </div>

            {{-- Kartu Informasi Temuan Skrining (Triage EWS) --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <span class="fw-bold small" style="color: #991B1B;">&#128200; Informasi Temuan Skrining (Simulasi Triage EWS)</span>
                    <span id="emergencySeverityBadge" class="badge rounded-pill px-3 py-1" style="background-color: #991B1B; color: #FFFFFF; font-size: 0.68rem;">Kritis (Simulasi)</span>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100" style="background-color: #FDF6F6; border: 1px solid #F7D4D4;">
                            <div class="text-muted" style="font-size: 0.68rem;">Tingkat Klasifikasi EWS</div>
                            <div id="emergencyClassTitle" class="fw-bold small mb-1" style="color: #991B1B;">Merah (Risiko Sangat Tinggi)</div>
                            <div class="text-secondary" style="font-size: 0.72rem;">Memerlukan intervensi medis darurat tingkat pertama.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100" style="background-color: #FDF6F6; border: 1px solid #F7D4D4;">
                            <div class="text-muted" style="font-size: 0.68rem;">Parameter Pemicu Utama</div>
                            <div id="emergencyTriggerParam" class="fw-bold small mb-1" style="color: #991B1B;">Kombinasi Tekanan Darah &amp; Saturasi O<sub>2</sub></div>
                            <div id="emergencyTriggerDetail" class="text-secondary" style="font-size: 0.72rem;">Nilai pengukuran melampaui batas ambang aman posyandu.</div>
                        </div>
                    </div>
                </div>

                {{-- Ringkasan Angka Vital Saat Triage Merah --}}
                <div id="emergencyVitalsStrip" class="p-3 rounded-3 mb-3 d-flex flex-wrap gap-3 justify-content-between small" style="background-color: #FFF9F9; border: 1px dashed #F3B4B4; font-size: 0.74rem; color: #7F1D1D;">
                    <span>TD: <strong id="emBp">185/115 mmHg</strong></span>
                    <span>SpO<sub>2</sub>: <strong id="emSpo2">89%</strong></span>
                    <span>Nadi: <strong id="emPulse">112 bpm</strong></span>
                    <span>Suhu: <strong id="emTemp">38,9 &deg;C</strong></span>
                </div>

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
                        <span>Tetap duduk tenang di kiosk. Jangan berdiri mendadak dan segera tekan tombol panggil kader di bilik samping.</span>
                    </div>
                    <div class="p-3 rounded-3 d-flex align-items-start gap-3 small" style="background-color: #E7F4F1; color: #163E3A;">
                        <span class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0" style="width: 24px; height: 24px; background-color: #0B4F4A; font-size: 0.75rem;">2</span>
                        <span>Pemeriksaan fisik langsung oleh kader. Kader terlatih akan melakukan verifikasi manual dan mencocokkan keluhan vital.</span>
                    </div>
                    <div class="p-3 rounded-3 d-flex align-items-start gap-3 small" style="background-color: #E7F4F1; color: #163E3A;">
                        <span class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0" style="width: 24px; height: 24px; background-color: #0B4F4A; font-size: 0.75rem;">3</span>
                        <span>Aktivasi koordinasi rujukan darurat desa. Jika kondisi tidak stabil, kader langsung menghubungi ambulans desa menuju Pustu/Puskesmas.</span>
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
                    Simulasi antarmuka pemanggilan kader Posyandu di bilik pemeriksaan untuk mendampingi warga dan menghubungi bidan desa.
                </p>

                <div class="bg-white rounded-3 p-3 mb-3 small" style="font-size: 0.76rem;">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-secondary">Petugas Posyandu (Contoh):</span>
                        <strong style="color: #0B4F4A;">Kader Warsiti</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-secondary">Titik Keberadaan:</span>
                        <strong style="color: #0B4F4A;">Ruang Skrining Melati III</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Status Sinyal (Simulasi):</span>
                        <strong id="kaderSignalStatus" style="color: #B42318;">&bull; Standby (Mode Simulasi)</strong>
                    </div>
                </div>

                <button type="button" id="callKaderBtn" class="btn sehati-btn-primary w-100 py-3 rounded-3 mb-2">
                    &#128276; Simulasi Panggil Kader
                </button>
                <div id="kaderCallFeedback" class="text-center text-secondary" style="font-size: 0.68rem;">
                    Mode simulasi antarmuka: tidak mengirim sinyal darurat ke layanan kesehatan nyata.
                </div>
            </div>

            {{-- Koordinasi Fasilitas Rujukan Tingkat 1 --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-2" style="background-color: #E7F4F1; color: #0D655D;">+</span>
                        <div>
                            <div class="fw-bold small" style="color: #0B4F4A;">Koordinasi Fasilitas Rujukan Tingkat 1</div>
                            <div class="text-secondary" style="font-size: 0.7rem;">Puskesmas Pembantu (Pustu) &amp; Puskesmas Induk</div>
                        </div>
                    </div>
                    <span class="badge rounded-pill" style="background-color: #FEF3C7; color: #92400E; font-size: 0.65rem;">Simulasi</span>
                </div>
                <p class="small text-secondary mb-3" style="font-size: 0.75rem; line-height: 1.5;">
                    Dalam alur penuh SEHATI, lembar ringkasan digital EWS diteruskan ke sistem pendaftaran gawat darurat Puskesmas setempat (saat ini berjalan dalam mode simulasi lokal).
                </p>

                <div class="row g-2">
                    <div class="col-6">
                        <div class="p-3 rounded-3 h-100" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Ambulan Desa (Contoh)</div>
                            <div class="fw-bold small font-monospace" style="color: #0B4F4A;">0812-7721-9900</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 h-100" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Puskesmas Induk</div>
                            <div class="fw-bold small" style="color: #0D655D;">Siaga 24 Jam</div>
                        </div>
                    </div>
                </div>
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
            <a href="{{ route('warga.ews.result', ['level' => 'merah']) }}" class="btn bg-white border px-3 py-2 rounded-3 fw-semibold small" style="color: #991B1B; border-color: #F3B4B4 !important;">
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
            <strong class="small" style="color: #92400E;">&#128682; Jalur Evakuasi &amp; Titik Kumpul Posyandu Melati Wangi III (Contoh)</strong>
            <button type="button" id="closeEvacuationBtn" class="btn btn-sm btn-outline-secondary py-0 px-2" style="min-height:auto;">Tutup</button>
        </div>
        <p class="small mb-0" style="color: #78350F;">
            1. Tetap duduk hingga Kader Warsiti tiba di bilik Kios #01. &bull; 2. Akses kursi roda berada 3 meter di sisi kanan pintu utama Balai Desa. &bull; 3. Jalur ambulans desa langsung terhubung melalui gerbang barat menuju Puskesmas Induk Sukamaju (jarak &plusmn; 2,4 km).
        </p>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const savedProfile = JSON.parse(sessionStorage.getItem('sehati_warga_profile') || 'null');
    if (savedProfile && savedProfile.nama) {
        document.getElementById('emPatientName').textContent = savedProfile.nama;
    }

    const savedVitals = JSON.parse(sessionStorage.getItem('sehati_vitals') || 'null');
    const savedTools = JSON.parse(sessionStorage.getItem('sehati_tool_levels') || 'null');
    const complaints = JSON.parse(sessionStorage.getItem('sehati_complaints') || 'null');

    sessionStorage.setItem('sehati_ews_level', 'merah');

    if (savedVitals) {
        document.getElementById('emBp').textContent = `${savedVitals.bp.replace(/\s+/g, '')} mmHg`;
        document.getElementById('emSpo2').textContent = `${savedVitals.spo2}%`;
        document.getElementById('emPulse').textContent = `${savedVitals.pulse} bpm`;
        document.getElementById('emTemp').innerHTML = `${savedVitals.temp.replace('.', ',')} &deg;C`;
    }

    const triggers = [];
    if (savedTools) {
        if (savedTools.tensimeter === 'merah') triggers.push(`Tekanan Darah Kritis (${savedVitals?.bp || '185/115'} mmHg)`);
        if (savedTools.oksimeter === 'merah') triggers.push(`Saturasi O₂ Rendah (${savedVitals?.spo2 || '89'}%)`);
        if (savedTools.termometer === 'merah') triggers.push(`Demam Tinggi (${savedVitals?.temp || '39.1'} °C)`);
        if (savedTools.antropometri === 'merah') triggers.push(`IMT Risiko Tinggi (${savedVitals?.bmi || '38.3'} kg/m²)`);
    }
    if (complaints && complaints.hasDanger) {
        triggers.push('Gejala Tanda Bahaya (Red Flag)');
    }

    if (triggers.length > 0) {
        document.getElementById('emergencyTriggerParam').textContent = triggers.join(' + ');
        document.getElementById('emergencyTriggerDetail').textContent = 'Terdeteksi dari simulasi pengukuran sensor kios & evaluasi gejala warga.';
    }

    const now = new Date();
    const jam = now.getHours().toString().padStart(2, '0');
    const menit = now.getMinutes().toString().padStart(2, '0');
    document.getElementById('emergencyTimeText').textContent = `Hari ini, ${jam}:${menit} WIB`;

    const callBtn = document.getElementById('callKaderBtn');
    const signalEl = document.getElementById('kaderSignalStatus');
    const feedbackEl = document.getElementById('kaderCallFeedback');

    callBtn.addEventListener('click', () => {
        callBtn.innerHTML = '&#10003; Simulasi Sinyal Terkirim (Mode Demo)';
        callBtn.style.backgroundColor = '#0D655D';
        signalEl.innerHTML = '&#10003; Simulasi Panggilan Diterima';
        signalEl.style.color = '#0D655D';
        feedbackEl.textContent = 'Simulasi selesai: pada sistem produksi, notifikasi dikirim ke perangkat kader.';
        feedbackEl.style.color = '#0B4F4A';
    });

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