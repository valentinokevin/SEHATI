{{-- Rahmadevi: W22; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;">
                &#128737; PORTAL WARGA / STATUS PENINJAUAN
            </div>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Status Peninjauan Dokter</h1>
            <p class="mb-0 small" style="color: #4A6663;">Pantau perkembangan peninjauan hasil pemeriksaan kesehatan Anda oleh tenaga medis Puskesmas Mitra secara langsung dan akurat.</p>
        </div>

        <div class="bg-white rounded-pill p-1 d-inline-flex gap-1 shadow-sm" style="border: 1px solid #DCEBE8;">
            <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold review-stage-btn active" data-stage="menunggu" style="font-size: 0.72rem; min-height: auto;">&bull; Menunggu Peninjauan</button>
            <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold review-stage-btn" data-stage="ditinjau" style="font-size: 0.72rem; min-height: auto;">&bull; Sedang Ditinjau</button>
            <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold review-stage-btn" data-stage="selesai" style="font-size: 0.72rem; min-height: auto;">&bull; Peninjauan Selesai</button>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri (7 Kolom) --}}
        <div class="col-lg-7 d-flex flex-column gap-3">
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">&#128203; Informasi Pemeriksaan</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Data terintegrasi rekam medis Posyandu</div>
                    </div>
                    <span class="badge rounded-pill px-3 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">&#10003; Data Pemeriksaan Terverifikasi</span>
                </div>

                <div class="row g-3 small">
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.68rem;">Nama Pasien</div>
                        <div class="fw-bold" style="color: #0B4F4A;">Siti Aminah</div>
                        <div class="text-muted mt-2" style="font-size: 0.68rem;">ID Kunjungan</div>
                        <div class="fw-bold font-monospace" style="color: #0B4F4A;">RES-20261008-01</div>
                        <div class="text-muted mt-2" style="font-size: 0.68rem;">Lokasi Kiosk</div>
                        <div class="fw-bold" style="color: #0B4F4A;">Kios Anjungan, Citarum</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.68rem;">Usia &amp; Jenis Kelamin</div>
                        <div class="fw-bold" style="color: #0B4F4A;">58 Tahun &bull; Perempuan</div>
                        <div class="text-muted mt-2" style="font-size: 0.68rem;">Waktu Pemeriksaan</div>
                        <div class="fw-bold" style="color: #0B4F4A;">08 Oktober 2026, 09:24 WIB</div>
                        <div class="text-muted mt-2" style="font-size: 0.68rem;">Kategori Triase EWS</div>
                        <span id="w22EwsBadge" class="badge rounded-pill px-2 py-1 mt-1" style="background-color: #FEF0C7; color: #B54708;">&bull; Kuning (Waspada)</span>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Hasil Skrining --}}
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="mb-2">
                    <div class="fw-bold small" style="color: #0B4F4A;">&#9888; Ringkasan Hasil Skrining</div>
                    <div class="text-secondary" style="font-size: 0.72rem;">Hasil skrining menunjukkan indikator yang dapat ditinjau oleh tenaga kesehatan melalui layanan konsultasi.</div>
                </div>

                <span id="w22CategoryStrip" class="badge rounded-2 px-3 py-1 mb-3" style="background-color: #991B1B; color: #FFFFFF; font-size: 0.68rem;">
                    KATEGORI KUNING — PERLU PENINJAUAN
                </span>

                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="p-3 rounded-3 h-100" style="background-color: #FDF6F6; border: 1px solid #F3D4D4;">
                            <div class="text-secondary" style="font-size: 0.68rem;">Tekanan Darah</div>
                            <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w22Bp">148/95</span> <small class="fw-normal fs-6 text-secondary">mmHg</small></div>
                            <span id="w22BpTag" class="badge rounded-pill" style="background-color: #FEE4E2; color: #B42318; font-size: 0.62rem;">Perlu Perhatian</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 h-100" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div class="text-secondary" style="font-size: 0.68rem;">Saturasi Oksigen</div>
                            <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w22Spo2">96</span> <small class="fw-normal fs-6 text-secondary">%</small></div>
                            <span class="badge rounded-pill" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.62rem;">Optimal</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 h-100" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div class="text-secondary" style="font-size: 0.68rem;">Denyut Nadi</div>
                            <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w22Pulse">105</span> <small class="fw-normal fs-6 text-secondary">BPM</small></div>
                            <span class="badge rounded-pill" style="background-color: #FEF0C7; color: #B54708; font-size: 0.62rem;">Perlu Peninjauan</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 h-100" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div class="text-secondary" style="font-size: 0.68rem;">Suhu Tubuh</div>
                            <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w22Temp">36,8</span> <small class="fw-normal fs-6 text-secondary">&deg;C</small></div>
                            <span class="badge rounded-pill" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.62rem;">Terukur</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 h-100" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div class="text-secondary" style="font-size: 0.68rem;">Antropometri</div>
                            <div class="fw-bold fs-6 my-1" style="color: #0B4F4A;"><span id="w22Weight">62,4</span><small class="fw-normal text-secondary">kg / </small><span id="w22Height">156</span><small class="fw-normal text-secondary">cm</small></div>
                            <span class="badge rounded-pill" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.62rem;">Terukur</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 h-100" style="background-color: #F4FAF9; border: 1px solid #DCEBE8;">
                            <div class="text-secondary" style="font-size: 0.68rem;">Indeks Massa Tubuh</div>
                            <div class="fw-bold fs-5 my-1" style="color: #0B4F4A;"><span id="w22Bmi">25,6</span> <small class="fw-normal fs-6 text-secondary">kg/m&sup2;</small></div>
                            <span class="badge rounded-pill" style="background-color: #FEF0C7; color: #B54708; font-size: 0.62rem;">Tercatat</span>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 small" style="background-color: #F4FAF9; color: #4A6663; font-size: 0.72rem;">
                    &#9432; Hasil EWS merupakan skrining awal penunjang Posyandu pedesaan dan bukan merupakan diagnosis medis definitif dokter.
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (5 Kolom) --}}
        <div class="col-lg-5 d-flex flex-column gap-3">
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <div class="fw-bold small" style="color: #0B4F4A;">&#129658; Progres Peninjauan Dokter</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Sinkronisasi Cloud Puskesmas Citarum</div>
                    </div>
                    <span class="text-secondary">&#8635;</span>
                </div>

                <div class="d-flex flex-column gap-3 small">
                    <div class="d-flex align-items-start gap-2">
                        <span class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0 mt-1" style="width: 22px; height: 22px; background-color: #0D655D; font-size: 0.68rem;">&#10003;</span>
                        <div>
                            <div class="fw-bold" style="color: #0B4F4A;">Hasil Skrining Diterima</div>
                            <div class="text-secondary" style="font-size: 0.72rem;">Data pemeriksaan telah diterima oleh sistem pada 08 Okt 2026, 09:24 WIB.</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-2">
                        <span id="w22Step2Dot" class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0 mt-1" style="width: 22px; height: 22px; background-color: #D97706; font-size: 0.68rem;">&#9201;</span>
                        <div>
                            <div id="w22Step2Title" class="fw-bold" style="color: #B45309;">Menunggu Peninjauan Dokter</div>
                            <div id="w22Step2Desc" class="text-secondary" style="font-size: 0.72rem;">Hasil pemeriksaan sedang menunggu evaluasi tenaga medis Puskesmas Mitra.</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-2">
                        <span id="w22Step3Dot" class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 22px; height: 22px; background-color: #E2E8F0; color: #64748B; font-size: 0.68rem;">&#128172;</span>
                        <div>
                            <div class="fw-bold" style="color: #0B4F4A;">Arahan Dokter Tersedia</div>
                            <div id="w22Step3Desc" class="text-secondary" style="font-size: 0.72rem;">Catatan dan rekomendasi tindak lanjut akan ditampilkan setelah peninjauan selesai.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold small" style="color: #0B4F4A;">&#127973; Informasi Tenaga Medis</span>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.66rem;">Puskesmas Mitra</span>
                </div>

                <div class="d-flex flex-column gap-2 small mb-3" style="font-size: 0.75rem;">
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Fasilitas Rujukan</span>
                        <strong style="color: #0B4F4A;">Pustu / Puskesmas Induk Citarum</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Penanggung Jawab</span>
                        <strong style="color: #0B4F4A;">dr. Aisyah Rahma (Telemedisin)</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Status Penugasan</span>
                        <strong id="w22AssignStatus" style="color: #D97706;">Antrean Review</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Jadwal Sesi Video Call</span>
                        <strong id="w22BookedSchedule" style="color: #0B4F4A;">13:00 – 16:00 WIB (Per 30 Menit)</strong>
                    </div>
                </div>

                <div class="p-2 rounded-3 text-secondary" style="background-color: #F4FAF9; font-size: 0.68rem;">
                    &#9432; Pemeriksaan mandiri buka pukul 08.00–12.00 WIB, sedangkan sesi konsultasi video call dokter dibuka pukul 13.00–16.00 WIB.
                </div>
            </div>

            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="fw-bold small mb-2" style="color: #0B4F4A;">&#9200; Pembaruan Status</div>
                <div class="p-3 rounded-3 d-flex flex-column gap-1 small mb-2" style="background-color: #F4FAF9; font-size: 0.74rem;">
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Status saat ini:</span>
                        <strong id="w22CurrentStatusText" style="color: #B45309;">Menunggu Peninjauan</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Waktu Pengajuan:</span>
                        <strong style="color: #0B4F4A;">08 Oktober 2026, 09:25 WIB</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Pembaruan Terakhir:</span>
                        <strong style="color: #0B4F4A;">Mengikuti sinkronisasi sistem</strong>
                    </div>
                </div>
                <div class="text-secondary" style="font-size: 0.68rem;">
                    Status peninjauan akan diperbarui secara otomatis ketika terdapat catatan tindak lanjut dari dokter jaga.
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
        <a href="{{ route('warga.ews.result') }}" class="btn sehati-btn-soft px-4 py-2 rounded-3">
            &larr; Kembali ke Hasil Skrining
        </a>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('warga.sync.status') }}" class="btn bg-white border px-3 py-2 rounded-3 fw-semibold small" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
                &#9655; Lihat Status Pengiriman
            </a>
            <a href="{{ route('warga.review.instructions') }}" class="btn bg-white border px-3 py-2 rounded-3 fw-semibold small" style="color: #0B4F4A; border-color: #9ECAC3 !important;">
                &#128221; Lihat Arahan Dokter
            </a>
            <a href="{{ route('warga.telemedicine.choose') }}" class="btn sehati-btn-primary px-4 py-2 rounded-3">
                &#129658; Konsultasi Dokter
            </a>
        </div>
    </div>
</div>

@push('styles')
<style>
    .review-stage-btn { color: #4A6663; background: transparent; border: none; }
    .review-stage-btn.active { background-color: #0B4F4A !important; color: #FFFFFF !important; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const savedVitals = JSON.parse(sessionStorage.getItem('sehati_vitals') || 'null');
    const savedLevel = sessionStorage.getItem('sehati_ews_level') || 'kuning';
    const bookedSlot = JSON.parse(sessionStorage.getItem('sehati_telemed_booking') || 'null');

    if (savedVitals) {
        document.getElementById('w22Bp').textContent = savedVitals.bp.replace(/\s+/g, '');
        document.getElementById('w22Spo2').textContent = savedVitals.spo2;
        document.getElementById('w22Pulse').textContent = savedVitals.pulse;
        document.getElementById('w22Temp').textContent = savedVitals.temp.replace('.', ',');
        document.getElementById('w22Weight').textContent = savedVitals.weight.replace('.', ',');
        document.getElementById('w22Height').textContent = savedVitals.height;
        document.getElementById('w22Bmi').textContent = savedVitals.bmi.replace('.', ',');
    }

    if (savedLevel === 'hijau') {
        const badge = document.getElementById('w22EwsBadge');
        badge.textContent = '• Hijau (Normal)';
        badge.style.backgroundColor = '#D1FADF';
        badge.style.color = '#027A48';

        const strip = document.getElementById('w22CategoryStrip');
        strip.textContent = 'KATEGORI HIJAU — KONSULTASI OPSIONAL / EDUKASI';
        strip.style.backgroundColor = '#0D655D';
    }

    if (bookedSlot && bookedSlot.dateLabel && bookedSlot.timeSlot) {
        document.getElementById('w22BookedSchedule').textContent = `${bookedSlot.dateLabel} • ${bookedSlot.timeSlot}`;
    }

    const stages = {
        menunggu: {
            dot2Bg: '#D97706', dot2Char: '⏱', title2: 'Menunggu Peninjauan Dokter', color2: '#B45309',
            desc2: 'Hasil pemeriksaan sedang menunggu evaluasi tenaga medis Puskesmas Mitra.',
            dot3Bg: '#E2E8F0', dot3Color: '#64748B',
            desc3: 'Catatan dan rekomendasi tindak lanjut akan ditampilkan setelah peninjauan selesai.',
            assign: 'Antrean Review', statusText: 'Menunggu Peninjauan'
        },
        ditinjau: {
            dot2Bg: '#0284C7', dot2Char: '👁', title2: 'Sedang Ditinjau dr. Aisyah Rahma', color2: '#0369A1',
            desc2: 'Dokter jaga sedang memeriksa 6 parameter vital dan keluhan warga.',
            dot3Bg: '#E2E8F0', dot3Color: '#64748B',
            desc3: 'Menunggu penyelesaian catatan klinis atau sesi video call pukul 13.00–16.00 WIB.',
            assign: 'Aktif Ditinjau Dokter', statusText: 'Sedang Ditinjau'
        },
        selesai: {
            dot2Bg: '#0D655D', dot2Char: '✓', title2: 'Peninjauan Dokter Selesai', color2: '#0D655D',
            desc2: 'Evaluasi parameter vital telah diverifikasi oleh dr. Aisyah Rahma.',
            dot3Bg: '#0D655D', dot3Color: '#FFFFFF',
            desc3: 'Arahan medis tersedia: klik tombol Lihat Arahan Dokter di bawah.',
            assign: 'Selesai Dievaluasi', statusText: 'Peninjauan Selesai'
        }
    };

    document.querySelectorAll('.review-stage-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const st = stages[btn.dataset.stage];
            document.querySelectorAll('.review-stage-btn').forEach(b => b.classList.toggle('active', b === btn));

            const d2 = document.getElementById('w22Step2Dot');
            d2.style.backgroundColor = st.dot2Bg;
            d2.textContent = st.dot2Char;
            const t2 = document.getElementById('w22Step2Title');
            t2.textContent = st.title2;
            t2.style.color = st.color2;
            document.getElementById('w22Step2Desc').textContent = st.desc2;

            const d3 = document.getElementById('w22Step3Dot');
            d3.style.backgroundColor = st.dot3Bg;
            d3.style.color = st.dot3Color;
            document.getElementById('w22Step3Desc').textContent = st.desc3;

            document.getElementById('w22AssignStatus').textContent = st.assign;
            document.getElementById('w22CurrentStatusText').textContent = st.statusText;
        });
    });
});
</script>
@endpush
@endsection