{{-- Rahmadevi: W23; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;">
                &#127973; PORTAL WARGA / LAYANAN TELEMEDICINE
            </div>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Pilih Layanan Konsultasi</h1>
            <p class="mb-0 small" style="color: #4A6663;">Dapatkan akses konsultasi dan arahan tenaga kesehatan melalui layanan telemedisin SEHATI secara mandiri atau didampingi kader Posyandu.</p>
        </div>

        <span class="badge rounded-pill px-3 py-2 bg-white" style="color: #0D655D; border: 1px solid #CBE4DF; font-size: 0.72rem;">
            &bull; Layanan Telehealth Terintegrasi
        </span>
    </div>

    <div class="rounded-4 p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: #F4FAF9; border: 1px solid #B5D5CE;">
        <div class="d-flex align-items-center gap-3 small">
            <span class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0" style="width: 34px; height: 34px; background-color: #0B4F4A;">&#128337;</span>
            <div>
                <div class="fw-bold" style="color: #0B4F4A;">Ketentuan Jam Operasional Kios &amp; Telemedisin Dokter (Kategori Hijau &amp; Kuning)</div>
                <div class="text-secondary" style="font-size: 0.74rem;">
                    <strong>08.00 – 12.00 WIB:</strong> Pemeriksaan Mandiri Sensor IoT Only &nbsp;&bull;&nbsp;
                    <strong>13.00 – 16.00 WIB:</strong> Sesi Video Call Dokter (Durasi 30 Menit / Sesi)
                </div>
            </div>
        </div>
        <span class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.7rem;">
            Pagi (08:00–12:00): Pilih Slot 13:00–16:00
        </span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <span class="fw-bold small" style="color: #0B4F4A;">&#9745; Informasi Pemeriksaan</span>
                    <span id="w23EwsBadge" class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.68rem;">&#9888; Kategori EWS Kuning - Peninjauan</span>
                </div>
                <div class="row g-2 small">
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.66rem;">Nama Lengkap &amp; Profil</div>
                        <div class="fw-bold" style="color: #0B4F4A;">Siti Aminah</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">58 Tahun &bull; Perempuan</div>
                        <div class="text-muted mt-2" style="font-size: 0.66rem;">Waktu Skrining</div>
                        <div class="fw-bold" style="color: #0B4F4A;">08 Okt 2026 &bull; 09:24 WIB</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.66rem;">ID Kunjungan</div>
                        <div class="fw-bold font-monospace" style="color: #0B4F4A;">RES-20261008-01</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Terverifikasi NIK KTP</div>
                        <div class="text-muted mt-2" style="font-size: 0.66rem;">Lokasi Posyandu</div>
                        <div class="fw-bold" style="color: #0B4F4A;">Anjungan, Citarum</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <span class="fw-bold small" style="color: #0B4F4A;">&#129658; Status Tenaga Medis</span>
                    <span class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">&#9729; Jadwal Terintegrasi</span>
                </div>
                <div class="row g-2 small mb-2">
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.66rem;">Fasilitas Rujukan</div>
                        <div class="fw-bold" style="color: #0B4F4A;">Puskesmas Citarum Raya</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Mitra Puskesmas Induk</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.66rem;">Jadwal Sesi Video Call</div>
                        <div class="fw-bold" style="color: #0D655D;">13:00 – 16:00 WIB</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Per sesi 30 menit (dr. Aisyah Rahma)</div>
                    </div>
                </div>
                <div class="p-2 rounded-3 text-secondary" style="background-color: #F4FAF9; font-size: 0.7rem;">
                    &#9432; Apabila pada jam pemeriksaan pagi (08.00–12.00) dokter belum membuka sesi video call, silakan pilih jadwal sesi antara pukul 13.00–16.00 WIB hari ini atau hari berikutnya.
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="bg-white rounded-4 p-4 h-100 d-flex flex-column justify-content-between" style="border: 1.5px solid #9ECAC3;">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background-color: #E7F4F1; color: #0B4F4A;">&#128249;</div>
                        <span class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">&bull; Sesi Aktif 13:00 – 16:00 WIB</span>
                    </div>

                    <h2 class="h5 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Konsultasi Video Call Sekarang</h2>
                    <p class="small text-secondary mb-3" style="line-height: 1.5;">
                        Mulai proses konsultasi telemedisin dengan dokter jaga Puskesmas langsung di layar kios (khusus kategori Hijau &amp; Kuning pada jam layanan VC).
                    </p>

                    <div class="d-flex flex-column gap-2 small mb-4" style="color: #2E4B48; font-size: 0.76rem;">
                        <div>&#10003; Video call langsung dengan dokter jaga (durasi 30 menit)</div>
                        <div>&#10003; Peninjauan hasil 6 parameter skrining vital secara real-time</div>
                        <div>&#10003; Rekomendasi medis &amp; arahan langkah berikutnya secara langsung</div>
                    </div>
                </div>

                <div>
                    <a href="{{ route('warga.telemedicine.session') }}" class="btn sehati-btn-primary w-100 py-3 rounded-3 mb-2">
                        &#128249; Hubungkan Video Call Sekarang
                    </a>
                    <div class="text-center text-secondary" style="font-size: 0.68rem;">Tersedia pada sesi 13:00 – 16:00 WIB atau mode simulasi langsung</div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="bg-white rounded-4 p-4 h-100 d-flex flex-column justify-content-between" style="border: 1px solid #DCEBE8;">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background-color: #E7F4F1; color: #0B4F4A;">&#128197;</div>
                        <span class="badge rounded-pill px-3 py-1" style="background-color: #F4FAF9; color: #0D655D; border: 1px solid #CBE4DF; font-size: 0.68rem;">&#128197; Slot Per 30 Menit</span>
                    </div>

                    <h2 class="h5 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Jadwalkan Sesi Video Call</h2>
                    <p class="small text-secondary mb-3" style="line-height: 1.5;">
                        Pilih tanggal (hari ini atau hari berikutnya) dan slot 30 menit di rentang pukul <strong>13.00 – 16.00 WIB</strong> sesuai ketersediaan jadwal dokter.
                    </p>

                    <div class="d-flex flex-column gap-2 small mb-4" style="color: #2E4B48; font-size: 0.76rem;">
                        <div>&#10003; Pilihan tanggal hari ini maupun hari-hari berikutnya (besok/lusa)</div>
                        <div>&#10003; Slot 30 menit (13:00–16:00) menyesuaikan ketersediaan dokter</div>
                        <div>&#10003; Mudah dijadwalkan ulang bila slot dokter tertentu penuh/berhalangan</div>
                    </div>
                </div>

                <div>
                    <a href="{{ route('warga.appointment.slots') }}" class="btn bg-white border w-100 py-3 rounded-3 fw-semibold mb-2" style="color: #0B4F4A; border-color: #9ECAC3 !important;">
                        &#128197; Pilih Jadwal Konsultasi (13:00 – 16:00)
                    </a>
                    <div class="text-center text-secondary" style="font-size: 0.68rem;">Konfirmasi terintegrasi buku rekam Kios Anjungan</div>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-4">
        <h3 class="h6 fw-bold font-serif-sehati mb-3" style="color: #0B4F4A;">&#128161; Apa yang Bisa Anda Dapatkan?</h3>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="bg-white rounded-4 p-3 h-100" style="border: 1px solid #E3ECEA;">
                    <div class="fw-bold small mb-1" style="color: #0B4F4A;">Peninjauan Hasil Pemeriksaan</div>
                    <p class="text-secondary mb-0" style="font-size: 0.73rem;">Tenaga kesehatan dapat langsung meninjau hasil skrining 6 parameter vital Anda.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white rounded-4 p-3 h-100" style="border: 1px solid #E3ECEA;">
                    <div class="fw-bold small mb-1" style="color: #0B4F4A;">Arahan Kesehatan Personal</div>
                    <p class="text-secondary mb-0" style="font-size: 0.73rem;">Mendapatkan penjelasan medis yang mudah dipahami serta rekomendasi pola makan &amp; asupan gizi.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white rounded-4 p-3 h-100" style="border: 1px solid #E3ECEA;">
                    <div class="fw-bold small mb-1" style="color: #0B4F4A;">Tindak Lanjut Terarah</div>
                    <p class="text-secondary mb-0" style="font-size: 0.73rem;">Informasi rujukan resmi ke Puskesmas Pembantu (Pustu) apabila memerlukan resep obat atau tindakan medis.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #C6E2DC;">
        <div style="max-width: 650px;">
            <div class="fw-bold small mb-1" style="color: #0B4F4A;">Tidak Ingin Konsultasi Sekarang?</div>
            <div class="small" style="color: #36524F; font-size: 0.75rem;">
                Anda tetap dapat menyelesaikan sesi di kios dan mencetak atau menyimpan ringkasan hasil skrining mandiri. Untuk hasil kategori Kuning, disarankan tetap berkonsultasi dengan dokter atau kader Posyandu.
            </div>
        </div>
        <a href="{{ route('warga.screening.finish') }}" class="btn bg-white border px-4 py-2 rounded-3 fw-semibold small" style="color: #0B4F4A; border-color: #B5D5CE !important;">
            Tidak Konsultasi Sekarang &rarr;
        </a>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="{{ route('warga.review.status') }}" class="small fw-semibold text-decoration-none" style="color: #0B4F4A;">
            &larr; Kembali ke Status Peninjauan (W22)
        </a>
        <div class="text-secondary small" style="font-size: 0.74rem;">
            &#128205; Kios Anjungan &nbsp;&bull;&nbsp; ID Sesi: <span class="font-monospace">RES-20261008-01</span>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const level = sessionStorage.getItem('sehati_ews_level') || 'kuning';
    const badge = document.getElementById('w23EwsBadge');
    if (level === 'hijau') {
        badge.textContent = '✓ Kategori EWS Hijau - Konsultasi Opsional';
        badge.style.backgroundColor = '#D1FADF';
        badge.style.color = '#027A48';
    }
});
</script>
@endpush
@endsection