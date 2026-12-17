{{-- Rahmadevi: W30; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 980px;">
    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-4" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;">
            RIWAYAT KUNJUNGAN / HASIL TERSIMPAN
        </div>
        <h1 class="h2 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Detail Riwayat Pemeriksaan</h1>
        <p class="mb-0 small" style="color: #4A6663;">Siti Aminah &bull; 58 tahun &bull; Kios Anjungan, Dusun Citarum &bull; Kamis, 08 Oktober 2026</p>
    </div>

    {{-- Kartu 1: Metadata Kunjungan --}}
    <div class="bg-white rounded-4 p-4 mb-4" style="border: 1px solid #DCEBE8;">
        <h2 class="h6 fw-bold font-serif-sehati mb-3" style="color: #0B4F4A;">Kunjungan #RES-20261008-01</h2>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background-color: #EBF6F4;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">STATUS EWS</div>
                    <div id="w30EwsStatusText" class="fw-bold small" style="color: #0B4F4A;">Kuning &bull; Perlu Peninjauan</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background-color: #EBF6F4;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">WAKTU PEMERIKSAAN</div>
                    <div class="fw-bold small" style="color: #0B4F4A;">09:15 WIB</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background-color: #EBF6F4;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">SUMBER</div>
                    <div class="fw-bold small" style="color: #0B4F4A;">Data sensor IoT &bull; Kios SEHATI</div>
                </div>
            </div>
        </div>

        <div class="small text-secondary" style="font-size: 0.74rem;">
            Hasil ini adalah riwayat skrining, bukan diagnosis otomatis. Peninjauan dokter dicatat secara terpisah.
        </div>
    </div>

    {{-- Kartu 2: Ringkasan Parameter Pemeriksaan --}}
    <div class="bg-white rounded-4 p-4 mb-4" style="border: 1px solid #DCEBE8;">
        <h2 class="h6 fw-bold font-serif-sehati mb-3" style="color: #0B4F4A;">Ringkasan Parameter Pemeriksaan</h2>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">TEKANAN DARAH</div>
                    <div id="w30Bp" class="fw-bold fs-3" style="color: #0D655D;">148/95</div>
                    <div id="w30BpNote" class="text-secondary" style="font-size: 0.7rem;">mmHg &bull; perlu ditinjau</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">SATURASI OKSIGEN</div>
                    <div class="fw-bold fs-3" style="color: #0D655D;"><span id="w30Spo2">96</span>%</div>
                    <div class="text-secondary" style="font-size: 0.7rem;">SpO<sub>2</sub> &bull; terukur</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">DENYUT NADI</div>
                    <div class="fw-bold fs-3" style="color: #0D655D;"><span id="w30Pulse">105</span> bpm</div>
                    <div id="w30PulseNote" class="text-secondary" style="font-size: 0.7rem;">Perlu peninjauan</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">SUHU TUBUH</div>
                    <div class="fw-bold fs-3" style="color: #0D655D;"><span id="w30Temp">36,8</span> &deg;C</div>
                    <div class="text-secondary" style="font-size: 0.7rem;">Termometer IR</div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 rounded-3" style="background-color: #EBF6F4;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">BERAT BADAN</div>
                    <div class="fw-bold small" style="color: #0B4F4A;"><span id="w30Weight">62,4</span> kg</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3" style="background-color: #EBF6F4;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">TINGGI BADAN</div>
                    <div class="fw-bold small" style="color: #0B4F4A;"><span id="w30Height">156</span> cm</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3" style="background-color: #EBF6F4;">
                    <div class="text-uppercase fw-bold mb-1" style="font-size: 0.64rem; color: #5C6F6D;">IMT</div>
                    <div class="fw-bold small" style="color: #0B4F4A;"><span id="w30Bmi">25,6</span> kg/m&sup2;</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Kartu 3: Catatan Kunjungan --}}
    <div class="bg-white rounded-4 p-4 mb-4" style="border: 1px solid #DCEBE8;">
        <h2 class="h6 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Catatan Kunjungan</h2>
        <p id="w30ComplaintLine" class="small mb-2" style="color: #163E3A;">
            Keluhan: pusing tengkuk, badan lemas; obat Amlodipine rutin habis beberapa hari sebelum pemeriksaan.
        </p>
        <p id="w30HistoryLine" class="small text-secondary mb-2" style="font-size: 0.78rem;">
            Riwayat yang tercatat: hipertensi sebelumnya; alergi penisilin/amoksisilin.
        </p>
        <p id="w30FollowupLine" class="small fw-semibold mb-0" style="color: #0D655D; font-size: 0.78rem;">
            Tindak lanjut: menunggu atau melihat arahan dokter mitra sesuai status peninjauan.
        </p>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex justify-content-center gap-3">
        <a href="{{ route('warga.history.index') }}" class="btn px-4 py-3 rounded-3 fw-semibold" style="background-color: #E7F4F1; color: #0B4F4A;">
            Kembali ke Daftar Riwayat
        </a>
        <a href="{{ route('warga.history.verify') }}" class="btn sehati-btn-primary px-4 py-3 rounded-3">
            Verifikasi Ulang
        </a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const savedVitals = JSON.parse(sessionStorage.getItem('sehati_vitals') || 'null');
    const savedLevel = sessionStorage.getItem('sehati_ews_level') || 'kuning';
    const savedComplaints = JSON.parse(sessionStorage.getItem('sehati_complaints') || 'null');
    const savedNote = sessionStorage.getItem('sehati_doctor_note');
    const savedProfile = JSON.parse(sessionStorage.getItem('sehati_warga_profile') || 'null');

    if (savedVitals) {
        document.getElementById('w30Bp').textContent = savedVitals.bp.replace(/\s+/g, '');
        document.getElementById('w30Spo2').textContent = savedVitals.spo2;
        document.getElementById('w30Pulse').textContent = savedVitals.pulse;
        document.getElementById('w30Temp').textContent = savedVitals.temp.replace('.', ',');
        document.getElementById('w30Weight').textContent = savedVitals.weight.replace('.', ',');
        document.getElementById('w30Height').textContent = savedVitals.height;
        document.getElementById('w30Bmi').textContent = savedVitals.bmi.replace('.', ',');
    }

    if (savedLevel === 'hijau') {
        document.getElementById('w30EwsStatusText').textContent = 'Hijau • Kondisi Normal';
        document.getElementById('w30BpNote').textContent = 'mmHg • normal';
        document.getElementById('w30PulseNote').textContent = 'Normal';
    } else if (savedLevel === 'merah') {
        document.getElementById('w30EwsStatusText').textContent = 'Merah • Bantuan Segera';
        document.getElementById('w30BpNote').textContent = 'mmHg • risiko kritis';
    }

    if (savedComplaints && savedComplaints.primary) {
        document.getElementById('w30ComplaintLine').textContent =
            `Keluhan: ${savedComplaints.primary} (${savedComplaints.duration}, tingkat ${savedComplaints.severity}).`;
    }

    if (savedProfile) {
        document.getElementById('w30HistoryLine').textContent =
            `Riwayat yang tercatat: ${savedProfile.history}; alergi ${savedProfile.allergy}; obat rutin ${savedProfile.medication}.`;
    }

    if (savedNote) {
        document.getElementById('w30FollowupLine').textContent = `Arahan dokter: ${savedNote}`;
    }
});
</script>
@endpush
@endsection