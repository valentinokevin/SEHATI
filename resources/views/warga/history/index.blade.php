{{-- Rahmadevi: W29; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1040px;">
    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <div class="fw-bold mb-1" style="font-size: 0.72rem; color: #0D655D;">
                &bull; Rekam Data Warga
            </div>
            <h1 class="h2 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Profil Pengguna &amp; Riwayat<br>Pengecekan Kios</h1>
            <p class="mb-0 small" style="color: #4A6663; max-width: 480px;">Kelola data identitas warga, wali pendamping, kondisi khusus, serta riwayat penimbangan &amp; biometrik terintegrasi IoT.</p>
        </div>

        <div class="d-flex flex-column align-items-end gap-2 ms-auto">
            <div class="bg-white rounded-3 px-3 py-2 shadow-sm small" style="border: 1px solid #DCEBE8;">
                <div class="fw-bold" style="color: #0B4F4A; font-size: 0.74rem;">&#128197; 08 Oktober 2026 &bull; 09:15 WIB</div>
                <div class="text-secondary" style="font-size: 0.66rem;">Kios Anjungan &bull; Desa Sukamaju</div>
            </div>
            <x-sehati-logo :height="74" class="d-none d-md-block" />
        </div>
    </div>

    {{-- Bagian Profil & Detail Rekam Medis --}}
    <div class="row g-4 mb-4 align-items-stretch">
        {{-- Kolom Kiri (4 Kolom): Kartu Identitas Singkat & Wali --}}
        <div class="col-lg-4">
            <div class="bg-white rounded-4 p-4 h-100 d-flex flex-column justify-content-between" style="border: 1px solid #DCEBE8;">
                <div>
                    <div class="mb-3">
                        <span class="badge rounded-pill px-3 py-1" style="background-color: #D1FADF; color: #027A48; font-size: 0.68rem;">BPJS Aktif</span>
                    </div>

                    <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0" style="width: 54px; height: 54px; background-color: #0B4F4A; font-size: 1.1rem;">
                            SA
                        </div>
                        <div>
                            <div class="fw-bold fs-6" style="color: #0B4F4A;">Siti Aminah</div>
                            <div class="small text-secondary">58 Tahun &bull; Perempuan</div>
                            <div class="text-muted" style="font-size: 0.68rem;">RT 02 / RW 04, Dusun Citarum</div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-1 small mb-3 pb-3 border-bottom" style="font-size: 0.74rem;">
                        <div class="d-flex justify-content-between">
                            <span class="text-secondary">NIK Dukcapil</span>
                            <strong class="font-monospace" style="color: #0B4F4A;">3201 &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; 0003</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-secondary">ID Rekam Kios</span>
                            <strong class="font-monospace" style="color: #0D655D;">USR-3201-8492</strong>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="text-uppercase fw-bold mb-2" style="font-size: 0.64rem; color: #5C6F6D;">PERINGATAN KLINIS &amp; TERAPI</div>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge rounded-2 px-2 py-1" style="background-color: #FEE4E2; color: #B42318; font-size: 0.68rem;">&#9888; Alergi Penisilin (Ruam)</span>
                            <span class="badge rounded-2 px-2 py-1" style="background-color: #E7F4F1; color: #0B4F4A; font-size: 0.68rem;">&#128138; Amlodipine 5mg (Rutin)</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 mb-3 d-flex align-items-center gap-2" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 32px; height: 32px; background-color: #0D655D; font-size: 0.75rem;">&#128101;</div>
                        <div>
                            <div class="text-uppercase fw-bold" style="font-size: 0.58rem; color: #5C6F6D;">WALI PENDAMPING RESMI</div>
                            <div class="fw-bold small" style="color: #0B4F4A;">Bpk. Ahmad Sobari</div>
                            <div class="text-secondary" style="font-size: 0.66rem;">Anak Kandung &bull; 0812-9843-7162</div>
                        </div>
                    </div>
                </div>

                <div class="text-center pt-2">
                    <x-sehati-logo :height="72" />
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (8 Kolom): Detail Rekam Medis & Catatan Kader --}}
        <div class="col-lg-8">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #DCEBE8;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <div>
                        <h2 class="h6 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Detail Rekam Medis &amp; Catatan Kader</h2>
                        <div class="text-secondary" style="font-size: 0.7rem;">Data demografi, wali pendamping, serta pemantauan riwayat penyakit primer.</div>
                    </div>
                    <a href="{{ route('warga.profile.edit') }}" class="btn btn-sm bg-white border px-3 py-1 rounded-3 fw-semibold" style="color: #0B4F4A; border-color: #D5E4E1 !important; font-size: 0.74rem; min-height: auto;">
                        &#9998; Edit Detail Profil
                    </a>
                </div>

                <div class="row g-2 small mb-2">
                    <div class="col-md-6">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">NAMA LENGKAP SESUAI KTP</div>
                        <div class="p-2 px-3 rounded-3 fw-semibold" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">Siti Aminah</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">NOMOR INDUK KEPENDUDUKAN (NIK)</div>
                        <div class="p-2 px-3 rounded-3 fw-semibold font-monospace" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">3201 &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; 0003</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">TANGGAL LAHIR &amp; USIA</div>
                        <div class="row g-2">
                            <div class="col-6"><div class="p-2 px-3 rounded-3 fw-semibold" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">12 Mei 1968</div></div>
                            <div class="col-6"><div class="p-2 px-3 rounded-3 fw-semibold" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">58 Thn (Dewasa)</div></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">NO. WHATSAPP / TELEPON WALI</div>
                        <div class="p-2 px-3 rounded-3 fw-semibold font-monospace" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">0812-9843-7162</div>
                    </div>
                    <div class="col-12">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">ALAMAT LENGKAP &amp; DUSUN</div>
                        <div class="p-2 px-3 rounded-3 fw-semibold" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">Dusun Citarum RT 02 / RW 04, Desa Sukamaju, Kec. Jonggol, Kab. Bogor</div>
                    </div>
                    <div class="col-12">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">RIWAYAT PENYAKIT TERDAHULU (KRONIS / MENULAR)</div>
                        <div class="p-2 px-3 rounded-3 fw-semibold" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">Riwayat hipertensi (tercatat sebelumnya), Gastritis Kronis 2023</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">OBAT RUTIN KONSUMSI</div>
                        <div class="p-2 px-3 rounded-3 fw-semibold" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">Amlodipine 5mg (1x sehari malam)</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">ALERGI OBAT / MAKANAN</div>
                        <div class="p-2 px-3 rounded-3 fw-semibold" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">Penisilin &amp; Amoksisilin (Ruam kemerahan)</div>
                    </div>
                    <div class="col-12">
                        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.62rem; color: #5C6F6D;">KONDISI KHUSUS &amp; OBSERVASI FISIK POSYANDU</div>
                        <div class="p-2 px-3 rounded-3 fw-semibold" style="background-color: #F7FCFB; border: 1px solid #E3ECEA; color: #0B4F4A;">Tidak Hamil, Mobilitas Mandiri dengan Pendampingan Ringan, Sering mengeluh pusing tengkuk saat lelah mengangkat beban atau cuaca panas terik.</div>
                    </div>
                </div>

                <div class="p-3 rounded-3 mt-3 small" style="background-color: #E7F4F1; border: 1px solid #C6E2DC; color: #163E3A; font-size: 0.72rem;">
                    <div class="fw-bold mb-1" style="color: #0B4F4A;">&#128737; Persetujuan Pemrosesan Data</div>
                    <div>Persetujuan digital didampingi wali (Formulir Skrining Posyandu v2.4, 08 Okt 2026 09:12 WIB).</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Log Riwayat Kunjungan & Metadata Biometrik Kios --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Log Riwayat Kunjungan &amp; Metadata Biometrik Kios</h2>
            <small class="text-secondary">Pencatatan berurutan sensor tensi, saturasi oksigen, temperatur tubuh, serta indeks massa tubuh.</small>
        </div>
        <a href="{{ route('warga.history.show') }}" class="btn sehati-btn-primary px-4 py-2 rounded-3 small">
            Lihat Detail Kunjungan
        </a>
    </div>

    {{-- Entri 01: Kunjungan Hari Ini --}}
    <div class="bg-white rounded-4 p-4 mb-3" style="border: 1px solid #DCEBE8;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="rounded-3 d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; background-color: #E7F4F1; color: #0B4F4A;">01</span>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <strong style="color: #0B4F4A;">Kunjungan Hari Ini &bull; 08 Oktober 2026</strong>
                        <span id="w29LatestBadge" class="badge rounded-pill px-2 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.66rem;">Tinjau Dokter</span>
                    </div>
                    <div class="text-secondary" style="font-size: 0.7rem;">Pukul 09:15 WIB &bull; Kios Anjungan Mandiri Citarum #01 &bull; Dampingan: Kader Warsiti</div>
                </div>
            </div>
            <span class="text-secondary font-monospace" style="font-size: 0.72rem;">ID Hasil: <strong>#RES-20261008-01</strong></span>
        </div>

        <div class="row g-2">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.68rem;">&#128147; Tekanan Darah</div>
                    <div class="fw-bold fs-4 my-1" style="color: #0B4F4A;"><span id="w29Bp">148/95</span> <small class="fw-normal fs-6 text-secondary">mmHg</small></div>
                    <div id="w29BpTag" class="fw-semibold" style="font-size: 0.68rem; color: #B54708;">Meningkat</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.68rem;">&#129656; SpO<sub>2</sub> &amp; Denyut Nadi</div>
                    <div class="fw-bold fs-4 my-1" style="color: #0B4F4A;"><span id="w29Spo2">96</span><small class="fw-normal fs-6 text-secondary">%</small> / <span id="w29Pulse">105</span> <small class="fw-normal fs-6 text-secondary">bpm</small></div>
                    <div class="fw-semibold" style="font-size: 0.68rem; color: #0D655D;">Kualitas Sinyal Sensor: 99%</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.68rem;">&#127777; Suhu Tubuh</div>
                    <div class="fw-bold fs-4 my-1" style="color: #0B4F4A;"><span id="w29Temp">36,8</span> <small class="fw-normal fs-6 text-secondary">&deg;C</small></div>
                    <div class="fw-semibold" style="font-size: 0.68rem; color: #0D655D;">Afebris (Normal)</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.68rem;">&#9878; BB, TB &amp; IMT</div>
                    <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w29Weight">62,4</span> <small class="fw-normal text-secondary" style="font-size: 0.72rem;">kg &bull; <span id="w29Height">156</span> cm</small></div>
                    <div class="fw-semibold" style="font-size: 0.68rem; color: #0D655D;">IMT: <span id="w29Bmi">25,6</span> kg/m&sup2;</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Entri 02: Kunjungan Sebelumnya --}}
    <div class="bg-white rounded-4 p-4 mb-4" style="border: 1px solid #E3ECEA;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="rounded-3 d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; background-color: #F4F7F6; color: #4A6663;">02</span>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <strong style="color: #0B4F4A;">19 September 2026 &bull; 08:45 WIB</strong>
                        <span class="badge rounded-pill px-2 py-1" style="background-color: #D1FADF; color: #027A48; font-size: 0.66rem;">Rutin</span>
                    </div>
                    <div class="text-secondary" style="font-size: 0.7rem;">Pemeriksaan Rutin Posyandu</div>
                </div>
            </div>
            <span class="text-secondary font-monospace" style="font-size: 0.72rem;">#RES-20260919-44</span>
        </div>

        <div class="row g-2 mb-3 small text-center">
            <div class="col-6 col-md"><div class="p-2 rounded-3" style="background-color: #F7FCFB;"><div class="text-muted" style="font-size: 0.64rem;">Tekanan Darah</div><strong>125/82 mmHg</strong></div></div>
            <div class="col-6 col-md"><div class="p-2 rounded-3" style="background-color: #F7FCFB;"><div class="text-muted" style="font-size: 0.64rem;">Saturasi O2</div><strong>98% SpO2</strong></div></div>
            <div class="col-6 col-md"><div class="p-2 rounded-3" style="background-color: #F7FCFB;"><div class="text-muted" style="font-size: 0.64rem;">Denyut Nadi</div><strong>76 bpm</strong></div></div>
            <div class="col-6 col-md"><div class="p-2 rounded-3" style="background-color: #F7FCFB;"><div class="text-muted" style="font-size: 0.64rem;">Suhu Badan</div><strong>36,5 &deg;C</strong></div></div>
            <div class="col-12 col-md"><div class="p-2 rounded-3" style="background-color: #F7FCFB;"><div class="text-muted" style="font-size: 0.64rem;">Berat &amp; IMT</div><strong>62,1 kg (IMT 25,5)</strong></div></div>
        </div>

        <div class="p-2 px-3 rounded-3 small text-secondary" style="background-color: #F4FAF9; font-size: 0.72rem;">
            <strong>Catatan Kader:</strong> Pasien dalam kondisi fit, obat amlodipine diminum teratur tiap malam. Tidak ada keluhan sesak atau pusing.
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center">
        <a href="{{ route('warga.home') }}" class="btn sehati-btn-soft px-4 py-2 rounded-3">&larr; Kembali ke Beranda</a>
        <a href="{{ route('warga.history.show') }}" class="btn sehati-btn-primary px-4 py-2 rounded-3">Buka Detail Kunjungan &rarr;</a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const savedVitals = JSON.parse(sessionStorage.getItem('sehati_vitals') || 'null');
    const savedLevel = sessionStorage.getItem('sehati_ews_level') || 'kuning';

    if (savedVitals) {
        document.getElementById('w29Bp').textContent = savedVitals.bp.replace(/\s+/g, '');
        document.getElementById('w29Spo2').textContent = savedVitals.spo2;
        document.getElementById('w29Pulse').textContent = savedVitals.pulse;
        document.getElementById('w29Temp').textContent = savedVitals.temp.replace('.', ',');
        document.getElementById('w29Weight').textContent = savedVitals.weight.replace('.', ',');
        document.getElementById('w29Height').textContent = savedVitals.height;
        document.getElementById('w29Bmi').textContent = savedVitals.bmi.replace('.', ',');
    }

    const badge = document.getElementById('w29LatestBadge');
    if (savedLevel === 'hijau') {
        badge.textContent = 'Rutin / Normal';
        badge.style.backgroundColor = '#D1FADF';
        badge.style.color = '#027A48';
        document.getElementById('w29BpTag').textContent = 'Normal';
        document.getElementById('w29BpTag').style.color = '#0D655D';
    } else if (savedLevel === 'merah') {
        badge.textContent = 'Triage Merah (Darurat)';
        badge.style.backgroundColor = '#FEE4E2';
        badge.style.color = '#B42318';
        document.getElementById('w29BpTag').textContent = 'Kritis';
        document.getElementById('w29BpTag').style.color = '#B42318';
    }
});
</script>
@endpush
@endsection