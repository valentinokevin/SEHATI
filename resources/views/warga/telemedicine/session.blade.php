{{-- Rahmadevi: W25; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1060px;">
    {{-- Header Breadcrumb --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 0.66rem; color: #0D655D;">
                PORTAL WARGA / LAYANAN TELEMEDICINE / KONSULTASI
            </div>
            <h1 class="h4 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">
                Konsultasi Dokter &amp; Warga <span class="fw-normal small text-secondary">Terhubung dengan tenaga kesehatan untuk meninjau hasil pemeriksaan dan mendapatkan arahan kesehatan.</span>
            </h1>
        </div>
        <span class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.72rem;">
            &bull; Sesi Video Call (13:00 – 16:00 WIB)
        </span>
    </div>

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri (7 Kolom): Layar Video Call + Catatan Konsultasi --}}
        <div class="col-lg-7 d-flex flex-column gap-3">
            <div class="bg-white rounded-4 p-4 shadow-sm" style="border: 1px solid #DCEBE8;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold small" style="color: #0B4F4A;">&#128249; Konsultasi Bersama Dokter</span>
                    <div class="d-flex align-items-center gap-2 small">
                        <span id="callStatusPill" class="badge rounded-pill px-2 py-1" style="background-color: #D1FADF; color: #027A48; font-size: 0.68rem;">&bull; Panggilan Aktif (Sesi 30 Menit)</span>
                        <span id="callTimerDisplay" class="font-monospace fw-bold" style="color: #0B4F4A;">04:19</span>
                    </div>
                </div>

                {{-- Area Video Call HD Dokter + PiP Warga --}}
                <div class="position-relative rounded-4 overflow-hidden mb-3" style="height: 310px; background: linear-gradient(135deg, #163E3A 0%, #0B4F4A 60%, #1D5C55 100%);">
                    <div class="position-absolute top-0 start-0 end-0 p-3 d-flex justify-content-between align-items-center text-white" style="background: linear-gradient(180deg, rgba(0,0,0,0.45) 0%, transparent 100%); font-size: 0.72rem;">
                        <span><span class="text-danger">&#9679;</span> REC &bull; dr. Aisyah Rahma — Teleconsultation</span>
                        <span class="font-monospace opacity-75">Meeting ID: 438-901-734</span>
                    </div>

                    <div class="h-100 d-flex flex-column align-items-center justify-content-center text-white text-center px-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold mb-2 shadow" style="width: 82px; height: 82px; background-color: #E7F4F1; color: #0B4F4A; font-size: 1.6rem;">
                            AR
                        </div>
                        <div class="fw-bold fs-6">dr. Aisyah Rahma</div>
                        <div class="small opacity-75">Dokter Mitra Puskesmas Induk Citarum Raya</div>
                    </div>

                    {{-- Picture-in-Picture Warga Kios --}}
                    <div class="position-absolute bottom-0 end-0 m-3 rounded-3 p-2 text-white shadow" style="width: 145px; background-color: rgba(11, 79, 74, 0.92); border: 1px solid rgba(255,255,255,0.25);">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.6rem;">
                            <span class="badge bg-success">ANDA</span>
                            <span class="opacity-75">Kios RW 04</span>
                        </div>
                        <div class="fw-bold" style="font-size: 0.7rem;">Ibu Siti Aminah</div>
                        <div class="opacity-75" style="font-size: 0.6rem;">Kamera Kios Aktif</div>
                    </div>

                    <div class="position-absolute bottom-0 start-0 m-3">
                        <span class="badge rounded-2 px-2 py-1" style="background-color: rgba(0,0,0,0.55); font-size: 0.68rem;">
                            &#129658; Dokter Mitra SEHATI Resmi
                        </span>
                    </div>
                </div>

                <div class="text-secondary mb-3" style="font-size: 0.7rem;">&#128274; Koneksi Enkripsi Telemedisin SEHATI &bull; Slot Sesi Video Call 13:00 – 16:00 WIB</div>

                {{-- Kontrol Audio / Video / Akhiri Panggilan --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" id="toggleMicBtn" class="btn sehati-btn-soft px-3 py-2 rounded-3 small">&#127908; Mikrofon Aktif</button>
                        <button type="button" id="toggleCamBtn" class="btn sehati-btn-soft px-3 py-2 rounded-3 small">&#128247; Kamera Aktif</button>
                        <button type="button" class="btn sehati-btn-soft px-3 py-2 rounded-3 small">&#128266; Speaker 100%</button>
                    </div>
                    <button type="button" id="endCallBtn" class="btn btn-danger px-4 py-2 rounded-3 fw-semibold small">
                        &#128222; Akhiri Panggilan
                    </button>
                </div>
            </div>

            {{-- Catatan Konsultasi & Arahan Kesehatan --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small" style="color: #0B4F4A;">&#128221; Catatan Konsultasi &amp; Arahan Kesehatan</span>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.66rem;">Catatan Tenaga Kesehatan</span>
                </div>
                <div class="text-secondary mb-2" style="font-size: 0.72rem;">Ringkasan Interaksi Klinis Mandiri &amp; Arahan Dokter:</div>

                <textarea id="doctorNoteInput" rows="4" class="form-control rounded-3 small mb-3" style="background-color: #F7FCFB; border-color: #D5EAE5; color: #163E3A;">Pasien Ibu Siti Aminah telah berkonsultasi mengenai hasil pemeriksaan vital. Diberikan edukasi pembatasan natrium &lt; 2 gram/hari, senam lansia rutin di RW 04 setiap Sabtu, serta jadwalkan pemantauan ulang di Kios SEHATI bulan depan.</textarea>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="text-secondary" style="font-size: 0.7rem;">&#10003; Catatan akan otomatis tersimpan dalam lembar arahan dokter (W26).</span>
                    <button type="button" id="saveConsultNoteBtn" class="btn sehati-btn-soft px-3 py-2 rounded-3 small">
                        &#128190; Simpan Catatan Konsultasi
                    </button>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (5 Kolom): Informasi Warga, Hasil Skrining Vital & Status Sesi Kios --}}
        <div class="col-lg-5 d-flex flex-column gap-3">
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <span class="fw-bold small" style="color: #0B4F4A;">&#128100; Informasi Warga</span>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.66rem;">Terverifikasi</span>
                </div>
                <div class="d-flex flex-column gap-2 small" style="font-size: 0.75rem;">
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Nama Lengkap</span>
                        <strong style="color: #0B4F4A;">Ibu Siti Aminah</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Usia &amp; Gender</span>
                        <strong style="color: #0B4F4A;">58 Tahun &bull; Perempuan</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">ID Kunjungan</span>
                        <strong class="font-monospace" style="color: #0B4F4A;">RES-20261008-01 &#10003;</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Lokasi Kios</span>
                        <strong style="color: #0B4F4A;">Kios Anjungan, RW 04</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Waktu Skrining</span>
                        <strong style="color: #0B4F4A;">08 Okt 2026, 09:24 WIB</strong>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">&#128147; Hasil Skrining Vital</div>
                        <div class="text-secondary" style="font-size: 0.68rem;">Sesi W15 / W22</div>
                    </div>
                    <span id="w25EwsBadge" class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.68rem;">Kategori Kuning</span>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Tekanan Darah</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w25Bp">148/95</span> <small class="fw-normal fs-6 text-secondary">mmHg</small></div>
                            <div id="w25BpTag" class="fw-semibold" style="font-size: 0.66rem; color: #B54708;">Perlu Peninjauan</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Saturasi Oksigen</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w25Spo2">96</span> <small class="fw-normal fs-6 text-secondary">%</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">Optimal</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Denyut Nadi</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w25Pulse">105</span> <small class="fw-normal fs-6 text-secondary">BPM</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #B54708;">Perlu Peninjauan</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Suhu Tubuh</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w25Temp">36,8</span> <small class="fw-normal fs-6 text-secondary">&deg;C</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">Normal</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Berat Badan</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w25Weight">62,4</span> <small class="fw-normal fs-6 text-secondary">kg</small></div>
                            <div class="text-secondary" style="font-size: 0.66rem;">Tercatat</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Tinggi &amp; IMT</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w25Height">156</span> <small class="fw-normal fs-6 text-secondary">cm</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">IMT <span id="w25Bmi">25,6</span></div>
                        </div>
                    </div>
                </div>

                <div class="p-2 rounded-3 text-secondary" style="background-color: #F4FAF9; font-size: 0.68rem;">
                    &#9432; Hasil skrining merupakan data pendukung peninjauan tenaga kesehatan dan bukan diagnosis klinis langsung.
                </div>
            </div>

            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small mb-2" style="color: #0B4F4A;">&#128225; Status Sesi Kios</div>
                <div class="d-flex flex-column gap-1 small" style="font-size: 0.74rem;">
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Fasilitas Rujukan:</span>
                        <strong style="color: #0B4F4A;">Puskesmas Citarum Raya</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Saluran Telehealth:</span>
                        <strong style="color: #0B4F4A;">Kios Video HD Interaktif (30 Menit)</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Status Sesi:</span>
                        <strong id="w25SessionStateText" style="color: #0D655D;">Berlangsung (Sesi 13:00–16:00)</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
        <a href="{{ route('warga.telemedicine.choose') }}" class="btn sehati-btn-soft px-4 py-2 rounded-3">
            &larr; Kembali ke Pilihan Layanan (W23)
        </a>

        <a href="{{ route('warga.review.instructions') }}" class="btn sehati-btn-primary px-4 py-3 rounded-3">
            Simpan &amp; Lihat Arahan Dokter (W26) &rarr;
        </a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const savedVitals = JSON.parse(sessionStorage.getItem('sehati_vitals') || 'null');
    const savedLevel = sessionStorage.getItem('sehati_ews_level') || 'kuning';

    if (savedVitals) {
        document.getElementById('w25Bp').textContent = savedVitals.bp.replace(/\s+/g, '');
        document.getElementById('w25Spo2').textContent = savedVitals.spo2;
        document.getElementById('w25Pulse').textContent = savedVitals.pulse;
        document.getElementById('w25Temp').textContent = savedVitals.temp.replace('.', ',');
        document.getElementById('w25Weight').textContent = savedVitals.weight.replace('.', ',');
        document.getElementById('w25Height').textContent = savedVitals.height;
        document.getElementById('w25Bmi').textContent = savedVitals.bmi.replace('.', ',');
    }

    if (savedLevel === 'hijau') {
        const b = document.getElementById('w25EwsBadge');
        b.textContent = 'Kategori Hijau';
        b.style.backgroundColor = '#D1FADF';
        b.style.color = '#027A48';
        document.getElementById('w25BpTag').textContent = 'Normal';
        document.getElementById('w25BpTag').style.color = '#0D655D';
    }

    let totalSeconds = 259;
    let timerActive = true;
    const timerEl = document.getElementById('callTimerDisplay');
    const interval = setInterval(() => {
        if (!timerActive) return;
        totalSeconds++;
        const m = Math.floor(totalSeconds / 60).toString().padStart(2, '0');
        const s = (totalSeconds % 60).toString().padStart(2, '0');
        timerEl.textContent = `${m}:${s}`;
    }, 1000);

    document.getElementById('toggleMicBtn').addEventListener('click', function () {
        const muted = this.dataset.muted === '1';
        this.dataset.muted = muted ? '0' : '1';
        this.innerHTML = muted ? '&#127908; Mikrofon Aktif' : '&#128263; Mikrofon Dibisukan';
    });

    document.getElementById('toggleCamBtn').addEventListener('click', function () {
        const off = this.dataset.off === '1';
        this.dataset.off = off ? '0' : '1';
        this.innerHTML = off ? '&#128247; Kamera Aktif' : '&#128683; Kamera Nonaktif';
    });

    document.getElementById('endCallBtn').addEventListener('click', function () {
        timerActive = false;
        clearInterval(interval);
        document.getElementById('callStatusPill').textContent = '• Panggilan Selesai';
        document.getElementById('callStatusPill').style.backgroundColor = '#E2E8F0';
        document.getElementById('callStatusPill').style.color = '#334155';
        document.getElementById('w25SessionStateText').textContent = 'Selesai Konsultasi';
        this.textContent = 'Panggilan Diakhiri';
        this.disabled = true;
    });

    document.getElementById('saveConsultNoteBtn').addEventListener('click', function () {
        const note = document.getElementById('doctorNoteInput').value.trim();
        sessionStorage.setItem('sehati_doctor_note', note);
        const orig = this.innerHTML;
        this.innerHTML = '&#10003; Catatan Tersimpan';
        setTimeout(() => { this.innerHTML = orig; }, 1200);
    });
});
</script>
@endpush
@endsection