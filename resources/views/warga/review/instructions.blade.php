{{-- Rahmadevi: W26; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;">
                &#128737; PORTAL WARGA / HASIL PENINJAUAN DOKTER
            </div>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Arahan Dokter &amp; Hasil Peninjauan</h1>
            <p class="mb-0 small" style="color: #4A6663;">Peninjauan hasil pemeriksaan telah selesai. Silakan baca catatan dan rekomendasi tenaga kesehatan untuk langkah selanjutnya.</p>
        </div>

        <span class="badge rounded-pill px-3 py-2 bg-white" style="color: #0D655D; border: 1px solid #CBE4DF; font-size: 0.72rem;">
            &#10003; Peninjauan Selesai
        </span>
    </div>

    {{-- Strip Informasi Pemeriksaan --}}
    <div class="bg-white rounded-4 p-4 mb-4" style="border: 1px solid #DCEBE8;">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <span class="fw-bold small" style="color: #0B4F4A;">&#128203; Informasi Pemeriksaan</span>
            <span class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">&#10003; Data Pemeriksaan Terverifikasi</span>
        </div>
        <div class="row g-3 small">
            <div class="col-6 col-md-3">
                <div class="text-muted" style="font-size: 0.66rem;">Nama Lengkap &amp; Profil</div>
                <div class="fw-bold" style="color: #0B4F4A;">Siti Aminah</div>
                <div class="text-secondary" style="font-size: 0.7rem;">58 Tahun &bull; Perempuan</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted" style="font-size: 0.66rem;">ID Kunjungan Kiosk</div>
                <div class="fw-bold font-monospace" style="color: #0B4F4A;">RES-20261008-01</div>
                <div class="text-success" style="font-size: 0.68rem;">&#10003; Terverifikasi NIK KTP Warga</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted" style="font-size: 0.66rem;">Waktu Skrining Selesai</div>
                <div class="fw-bold" style="color: #0B4F4A;">08 Oktober 2026</div>
                <div class="text-secondary" style="font-size: 0.7rem;">09:24 WIB (Sesi Pengukuran)</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted" style="font-size: 0.66rem;">Lokasi Titik Posyandu</div>
                <div class="fw-bold" style="color: #0B4F4A;">Anjungan</div>
                <div class="text-secondary" style="font-size: 0.7rem;">Desa Citarum, RW 04</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4 align-items-start">
        {{-- Kolom Kiri (7 Kolom): Catatan Arahan Dokter + Rekomendasi + Resep & Rujukan --}}
        <div class="col-lg-7 d-flex flex-column gap-3">
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small mb-3 pb-2 border-bottom" style="color: #0B4F4A;">&#128221; Catatan dan Arahan Dokter</div>
                <div class="row g-3 small mb-3">
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.66rem;">Peninjau</div>
                        <div class="fw-bold" style="color: #0B4F4A;">dr. Aisyah Rahma (Dokter Mitra SEHATI)</div>
                        <div class="text-muted mt-2" style="font-size: 0.66rem;">Status Peninjauan</div>
                        <span class="badge rounded-pill px-2 py-1 mt-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">&bull; Selesai Ditinjau</span>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.66rem;">Fasilitas Kesehatan</div>
                        <div class="fw-bold" style="color: #0B4F4A;">Puskesmas Citarum Raya</div>
                        <div class="text-muted mt-2" style="font-size: 0.66rem;">Waktu Peninjauan</div>
                        <div class="fw-bold" style="color: #0B4F4A;">08 Oktober 2026 &bull; 13:40 WIB</div>
                    </div>
                </div>

                <div class="fw-bold small mb-2" style="color: #0B4F4A;">&#129658; Catatan Konsultasi</div>
                <div class="p-3 rounded-3 small mb-2" style="background-color: #F4FAF9; border: 1px solid #DCEBE8; color: #163E3A; line-height: 1.6;">
                    &ldquo;<span id="w26DoctorNoteText">Pasien Ibu Siti Aminah telah berkonsultasi mengenai hasil pemeriksaan tekanan darah. Keluhan pegal pada tengkuk berkurang setelah istirahat. Diberikan edukasi pembatasan natrium kurang dari 2 gram per hari, senam lansia rutin di RW 04 setiap Sabtu, serta jadwal pemantauan tekanan darah ulang di Kios SEHATI bulan depan.</span>&rdquo;
                </div>
                <div class="text-secondary" style="font-size: 0.7rem;">&#9729; Catatan resmi tersimpan otomatis ke rekam medis posyandu terintegrasi.</div>
            </div>

            {{-- Rekomendasi dan Tindak Lanjut --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small mb-3" style="color: #0B4F4A;">&#9745; Rekomendasi dan Tindak Lanjut</div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div>
                                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Edukasi Kesehatan</div>
                                <p class="text-secondary mb-2" style="font-size: 0.7rem;">Memperhatikan asupan natrium dan menerapkan pola hidup sehat gizi seimbang.</p>
                            </div>
                            <span class="fw-semibold" style="font-size: 0.7rem; color: #0D655D;">Panduan Pola Makan &rarr;</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div>
                                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Pemantauan Berkala</div>
                                <p class="text-secondary mb-2" style="font-size: 0.7rem;">Melakukan pemantauan tekanan darah secara berkala di Kios SEHATI setiap bulan.</p>
                            </div>
                            <span class="fw-semibold" style="font-size: 0.7rem; color: #0D655D;">Kalender Pemantauan &rarr;</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div>
                                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Konsultasi Lanjutan</div>
                                <p class="text-secondary mb-2" style="font-size: 0.7rem;">Melakukan pemeriksaan kembali sesuai jadwal (13:00–16:00 WIB) bila keluhan berulang.</p>
                            </div>
                            <a href="{{ route('warga.appointment.slots') }}" class="fw-semibold text-decoration-none" style="font-size: 0.7rem; color: #0D655D;">Jadwal Posyandu &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Informasi Resep Digital & Status Rujukan --}}
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                        <div class="fw-bold small mb-2" style="color: #0B4F4A;">&#128138; Informasi Resep Digital</div>
                        <div class="p-2 rounded-3 mb-2 small" style="background-color: #F7FCFB; color: #4A6663; font-size: 0.72rem;">
                            &#9432; Tidak ada resep digital baru yang diterbitkan pada peninjauan ini.
                        </div>
                        <p class="text-secondary mb-0" style="font-size: 0.71rem;">Pasien diarahkan melanjutkan obat rutin (Amlodipine 5mg) dan pembatasan natrium.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                        <div class="fw-bold small mb-2" style="color: #0B4F4A;">&#127973; Status Rujukan</div>
                        <div class="d-flex justify-content-between small mb-1" style="font-size: 0.72rem;">
                            <span class="text-secondary">Fasilitas Rujukan:</span>
                            <strong style="color: #0B4F4A;">Puskesmas Citarum Raya</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small mb-2" style="font-size: 0.72rem;">
                            <span class="text-secondary">Status:</span>
                            <span class="badge rounded-pill" style="background-color: #E7F4F1; color: #0D655D;">Belum Perlu Rujukan</span>
                        </div>
                        <p class="text-secondary mb-0" style="font-size: 0.71rem;">Kondisi saat ini dapat dimonitor secara aman di tingkat Posyandu.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (5 Kolom): Hasil Skrining Vital & Riwayat Peninjauan --}}
        <div class="col-lg-5 d-flex flex-column gap-3">
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold small" style="color: #0B4F4A;">&#128147; Hasil Skrining Vital</span>
                    <span id="w26EwsBadge" class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.68rem;">&bull; Kategori Kuning</span>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Tekanan Darah</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w26Bp">148/95</span> <small class="fw-normal fs-6 text-secondary">mmHg</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #B54708;">Perlu Peninjauan</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Saturasi O<sub>2</sub></div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w26Spo2">96</span> <small class="fw-normal fs-6 text-secondary">%</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">Optimal</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Denyut Nadi</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w26Pulse">105</span> <small class="fw-normal fs-6 text-secondary">BPM</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #B54708;">Perlu Peninjauan</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Suhu Tubuh</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w26Temp">36,8</span> <small class="fw-normal fs-6 text-secondary">&deg;C</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">Terukur</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Berat Badan</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w26Weight">62,4</span> <small class="fw-normal fs-6 text-secondary">kg</small></div>
                            <div class="text-secondary" style="font-size: 0.66rem;">Antropometri</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                            <div class="text-secondary" style="font-size: 0.66rem;">Tinggi &amp; IMT</div>
                            <div class="fw-bold fs-5" style="color: #0B4F4A;"><span id="w26Height">156</span> <small class="fw-normal fs-6 text-secondary">cm</small></div>
                            <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">IMT <span id="w26Bmi">25,6</span></div>
                        </div>
                    </div>
                </div>

                <div class="p-2 rounded-3 text-secondary" style="background-color: #F4FAF9; font-size: 0.68rem;">
                    &#9432; Hasil skrining merupakan data pendukung peninjauan tenaga kesehatan dan bukan diagnosis klinis resmi mandiri.
                </div>
            </div>

            {{-- Riwayat Peninjauan --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small mb-3" style="color: #0B4F4A;">&#9200; Riwayat Peninjauan</div>
                <div class="d-flex flex-column gap-2 small mb-3" style="font-size: 0.74rem;">
                    <div>
                        <div class="fw-bold" style="color: #0B4F4A;">&#10003; Pemeriksaan selesai</div>
                        <div class="text-secondary" style="font-size: 0.68rem;">09:24 WIB &bull; Selesai Pengukuran</div>
                    </div>
                    <div>
                        <div class="fw-bold" style="color: #0B4F4A;">&#10003; Hasil skrining tersimpan</div>
                        <div class="text-secondary" style="font-size: 0.68rem;">09:25 WIB &bull; Tersimpan Kios &amp; Cloud</div>
                    </div>
                    <div>
                        <div class="fw-bold" style="color: #0B4F4A;">&#10003; Hasil EWS ditinjau</div>
                        <div class="text-secondary" style="font-size: 0.68rem;">13:35 WIB &bull; Ditinjau Tenaga Medis</div>
                    </div>
                    <div>
                        <div class="fw-bold" style="color: #0B4F4A;">&#10003; Catatan &amp; arahan dokter</div>
                        <div class="text-secondary" style="font-size: 0.68rem;">13:40 WIB &bull; Selesai Dipublikasi</div>
                    </div>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top text-secondary" style="font-size: 0.68rem;">
                    <span>&#8635; Status Sinkronisasi</span>
                    <strong style="color: #0D655D;">Terkoneksi Real-time</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('warga.history.verify') }}" class="btn bg-white border px-3 py-2 rounded-3 fw-semibold small" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
                &#128203; Akses Riwayat Pemeriksaan
            </a>
            <a href="{{ route('warga.telemedicine.session') }}" class="btn sehati-btn-soft px-3 py-2 rounded-3 small">
                &#128249; Konsultasi Video Tambahan
            </a>
        </div>

        <a href="{{ route('warga.screening.finish') }}" class="btn sehati-btn-primary px-4 py-3 rounded-3">
            &#10003; Selesaikan Pemeriksaan
        </a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const savedVitals = JSON.parse(sessionStorage.getItem('sehati_vitals') || 'null');
    const savedNote = sessionStorage.getItem('sehati_doctor_note');
    const savedLevel = sessionStorage.getItem('sehati_ews_level') || 'kuning';

    if (savedNote) {
        document.getElementById('w26DoctorNoteText').textContent = savedNote;
    }

    if (savedVitals) {
        document.getElementById('w26Bp').textContent = savedVitals.bp.replace(/\s+/g, '');
        document.getElementById('w26Spo2').textContent = savedVitals.spo2;
        document.getElementById('w26Pulse').textContent = savedVitals.pulse;
        document.getElementById('w26Temp').textContent = savedVitals.temp.replace('.', ',');
        document.getElementById('w26Weight').textContent = savedVitals.weight.replace('.', ',');
        document.getElementById('w26Height').textContent = savedVitals.height;
        document.getElementById('w26Bmi').textContent = savedVitals.bmi.replace('.', ',');
    }

    if (savedLevel === 'hijau') {
        const b = document.getElementById('w26EwsBadge');
        b.textContent = '• Kategori Hijau';
        b.style.backgroundColor = '#D1FADF';
        b.style.color = '#027A48';
    }
});
</script>
@endpush
@endsection