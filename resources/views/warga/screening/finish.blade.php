{{-- Rahmadevi: W27; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 980px;">
    {{-- Indikator Tahap --}}
    <div class="d-flex justify-content-end mb-2">
        <div class="d-inline-flex align-items-center gap-2">
            <span class="fw-bold text-uppercase" style="font-size: 0.68rem; color: #3A5653;">Tahap Pemeriksaan 5/5</span>
            <div class="d-flex gap-1">
                <?php for ($i = 0; $i < 5; $i++): ?>
                    <span class="rounded-pill" style="width: 16px; height: 6px; background-color: #0B4F4A;"></span>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    {{-- Banner Utama Pemeriksaan Selesai --}}
    <div class="rounded-4 p-4 p-md-5 mb-4 text-center" style="background-color: #E7F4F1; border: 1.5px solid #B5D5CE;">
        <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold fs-4 mb-3 shadow-sm" style="width: 56px; height: 56px; background-color: #0B4F4A;">
            &#10003;
        </div>
        <div class="mb-2">
            <span class="badge rounded-pill px-3 py-1 bg-white" style="color: #0D655D; border: 1px solid #CBE4DF; font-size: 0.7rem;">
                &bull; Proses Pemeriksaan Selesai
            </span>
        </div>
        <h1 class="h2 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Pemeriksaan Selesai!</h1>
        <p class="small mb-0 mx-auto" style="color: #36524F; max-width: 520px; line-height: 1.5;">
            Terima kasih telah menggunakan layanan pemeriksaan kesehatan SEHATI. Seluruh tahapan pemeriksaan Anda telah selesai dan tercatat secara aman.
        </p>
    </div>

    {{-- Ringkasan Pemeriksaan --}}
    <div class="bg-white rounded-4 p-4 mb-3" style="border: 1px solid #DCEBE8;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <span class="fw-bold small" style="color: #0B4F4A;">&#128203; Ringkasan Pemeriksaan</span>
            <span id="w27EwsBadge" class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.7rem;">
                &#9888; Kategori Kuning — Memerlukan Peninjauan
            </span>
        </div>

        <div class="row g-3 small">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-muted" style="font-size: 0.64rem;">NAMA LENGKAP</div>
                    <div class="fw-bold" style="color: #0B4F4A;">Siti Aminah</div>
                    <div class="text-secondary" style="font-size: 0.7rem;">58 Tahun &bull; Perempuan</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-muted" style="font-size: 0.64rem;">ID KUNJUNGAN</div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold font-monospace" style="color: #0B4F4A;">RES-20261008-01</span>
                        <button type="button" id="copyVisitIdBtn" class="btn btn-sm bg-white border py-0 px-2" style="font-size: 0.64rem; min-height: auto;">Salin</button>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-muted" style="font-size: 0.64rem;">WAKTU PEMERIKSAAN</div>
                    <div class="fw-bold" style="color: #0B4F4A;">08 Oktober 2026</div>
                    <div class="text-secondary" style="font-size: 0.7rem;">09:24 WIB</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-muted" style="font-size: 0.64rem;">LOKASI POSYANDU</div>
                    <div class="fw-bold" style="color: #0B4F4A;">Anjungan</div>
                    <div class="text-secondary" style="font-size: 0.7rem;">Citarum, RW 04</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan Hasil Pengukuran (6 Parameter) --}}
    <div class="bg-white rounded-4 p-4 mb-3" style="border: 1px solid #DCEBE8;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold small" style="color: #0B4F4A;">&#128147; Ringkasan Hasil Pengukuran</span>
            <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.66rem;">6 Parameter Skrining Lengkap</span>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-6 col-md-2">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.66rem;">Tekanan Darah</div>
                    <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w27Bp">120/80</span> <small class="fw-normal text-secondary" style="font-size: 0.68rem;">mmHg</small></div>
                    <div id="w27BpTag" class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">Normal</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.66rem;">Saturasi Oksigen</div>
                    <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w27Spo2">98</span> <small class="fw-normal text-secondary" style="font-size: 0.68rem;">% SpO<sub>2</sub></small></div>
                    <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">Optimal</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.66rem;">Denyut Nadi</div>
                    <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w27Pulse">78</span> <small class="fw-normal text-secondary" style="font-size: 0.68rem;">BPM</small></div>
                    <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">Normal</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.66rem;">Suhu Tubuh</div>
                    <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w27Temp">36,5</span> <small class="fw-normal text-secondary" style="font-size: 0.68rem;">&deg;C</small></div>
                    <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">Normal</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.66rem;">Berat Badan</div>
                    <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w27Weight">55,0</span> <small class="fw-normal text-secondary" style="font-size: 0.68rem;">kg</small></div>
                    <div class="text-secondary" style="font-size: 0.66rem;">Tercatat</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="p-3 rounded-3 h-100" style="background-color: #F7FCFB; border: 1px solid #E3ECEA;">
                    <div class="text-secondary" style="font-size: 0.66rem;">Tinggi &amp; IMT</div>
                    <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w27Height">158</span> <small class="fw-normal text-secondary" style="font-size: 0.68rem;">cm</small></div>
                    <div class="fw-semibold" style="font-size: 0.66rem; color: #0D655D;">IMT <span id="w27Bmi">22,0</span></div>
                </div>
            </div>
        </div>

        <div class="text-secondary fst-italic" style="font-size: 0.68rem;">
            * Hasil pemeriksaan merupakan informasi skrining awal dan bukan diagnosis klinis resmi mandiri.
        </div>
    </div>

    {{-- Status Penyimpanan & Pengiriman Data --}}
    <div class="bg-white rounded-4 p-4 mb-4" style="border: 1px solid #DCEBE8;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold small" style="color: #0B4F4A;">&#9729; Status Penyimpanan &amp; Pengiriman Data</span>
            <a href="{{ route('warga.sync.status') }}" class="small fw-semibold text-decoration-none" style="color: #0D655D; font-size: 0.72rem;">
                Lihat Status Penyimpanan &amp; Pengiriman (W21) &rarr;
            </a>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100 d-flex align-items-start gap-3" style="background-color: #F4FAF9; border: 1px solid #C6E2DC;">
                    <div class="rounded-3 bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; color: #0D655D;">&#128190;</div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="fw-bold small" style="color: #0B4F4A;">Penyimpanan Kios Lokal</span>
                            <span class="badge rounded-pill" style="background-color: #D1FADF; color: #027A48; font-size: 0.62rem;">&#10003; Tersimpan Aman</span>
                        </div>
                        <p class="text-secondary mb-0" style="font-size: 0.71rem;">Data pemeriksaan telah tersimpan pada penyimpanan lokal terenkripsi perangkat Kios SEHATI.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100 d-flex align-items-start gap-3" style="background-color: #FEF7E6; border: 1px solid #F5D08A;">
                    <div class="rounded-3 bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; color: #B45309;">&#9729;</div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="fw-bold small" style="color: #0B4F4A;">Sinkronisasi Server Puskesmas</span>
                            <span class="badge rounded-pill" style="background-color: #FEF0C7; color: #B54708; font-size: 0.62rem;">&#9201; Menunggu Sinkronisasi</span>
                        </div>
                        <p class="text-secondary mb-0" style="font-size: 0.71rem;">Data menunggu koneksi server yang stabil untuk proses sinkronisasi otomatis ke basis data Puskesmas.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Langkah Selanjutnya --}}
    <div class="mb-4">
        <div class="fw-bold small mb-3" style="color: #0B4F4A;">&#9776; Langkah Selanjutnya</div>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                    <div class="fw-bold small mb-1" style="color: #0B4F4A;">Ikuti Catatan Kesehatan</div>
                    <p class="text-secondary mb-0" style="font-size: 0.73rem;">Perhatikan catatan konsultasi dan rekomendasi gaya hidup gizi seimbang serta pembatasan natrium sesuai arahan dokter.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                    <div class="fw-bold small mb-1" style="color: #0B4F4A;">Pemantauan Berkala</div>
                    <p class="text-secondary mb-0" style="font-size: 0.73rem;">Lakukan pemeriksaan tensi rutin kembali di Kios SEHATI Kios Anjungan setiap bulan.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                    <div class="fw-bold small mb-1" style="color: #0B4F4A;">Simpan ID Kunjungan</div>
                    <p class="text-secondary mb-0" style="font-size: 0.73rem;">Catat atau simpan ID kunjungan <strong>RES-20261008-01</strong> untuk mempermudah akses riwayat pemeriksaan Anda di kemudian hari.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Privasi & Keamanan Data --}}
    <div class="p-3 rounded-4 mb-4 d-flex align-items-center gap-3 small" style="background-color: #E7F4F1; border: 1px solid #C6E2DC; color: #163E3A;">
        <span class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 28px; height: 28px; background-color: #0B4F4A;">&#128274;</span>
        <div style="font-size: 0.74rem;">
            <strong>Privasi dan Keamanan Data:</strong> Data kesehatan Anda merupakan informasi pribadi yang dilindungi. Akses riwayat pemeriksaan hanya dapat dilakukan melalui proses verifikasi identitas resmi warga.
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
        <a href="{{ route('warga.history.verify') }}" class="btn bg-white border px-4 py-3 rounded-3 fw-semibold small" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
            &#128203; Lihat Riwayat Pemeriksaan
        </a>
        <a href="{{ route('warga.sync.status') }}" class="btn bg-white border px-4 py-3 rounded-3 fw-semibold small" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
            &#128190; Lihat Status Penyimpanan
        </a>
        <a href="{{ route('warga.home') }}" class="btn sehati-btn-primary px-4 py-3 rounded-3">
            &#127968; Selesai &amp; Kembali ke Beranda
        </a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const savedVitals = JSON.parse(sessionStorage.getItem('sehati_vitals') || 'null');
    const savedLevel = sessionStorage.getItem('sehati_ews_level') || 'kuning';

    if (savedVitals) {
        document.getElementById('w27Bp').textContent = savedVitals.bp.replace(/\s+/g, '');
        document.getElementById('w27Spo2').textContent = savedVitals.spo2;
        document.getElementById('w27Pulse').textContent = savedVitals.pulse;
        document.getElementById('w27Temp').textContent = savedVitals.temp.replace('.', ',');
        document.getElementById('w27Weight').textContent = savedVitals.weight.replace('.', ',');
        document.getElementById('w27Height').textContent = savedVitals.height;
        document.getElementById('w27Bmi').textContent = savedVitals.bmi.replace('.', ',');
    }

    const badge = document.getElementById('w27EwsBadge');
    if (savedLevel === 'hijau') {
        badge.textContent = '✓ Kategori Hijau — Kondisi Normal';
        badge.style.backgroundColor = '#D1FADF';
        badge.style.color = '#027A48';
    } else if (savedLevel === 'merah') {
        badge.textContent = '✱ Kategori Merah — Penanganan Darurat';
        badge.style.backgroundColor = '#FEE4E2';
        badge.style.color = '#B42318';
    }

    document.getElementById('copyVisitIdBtn').addEventListener('click', function () {
        navigator.clipboard?.writeText('RES-20261008-01');
        this.textContent = 'Tersalin ✓';
        setTimeout(() => { this.textContent = 'Salin'; }, 1500);
    });
});
</script>
@endpush
@endsection