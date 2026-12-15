{{-- Rahmadevi: W24; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 0.68rem; color: #0D655D;">
                PORTAL WARGA / JADWAL TELEMEDICINE
            </div>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Jadwalkan Konsultasi Video Call</h1>
            <p class="mb-0 small" style="color: #4A6663;">Pilih tanggal (hari ini atau hari-hari berikutnya) dan sesi video call berdurasi 30 menit di rentang pukul 13.00 – 16.00 WIB sesuai ketersediaan dokter.</p>
        </div>
        <span class="badge rounded-pill px-3 py-2 bg-white" style="color: #0D655D; border: 1px solid #CBE4DF; font-size: 0.72rem;">
            &#128197; Penjadwalan Konsultasi
        </span>
    </div>

    <div class="bg-white rounded-4 p-4 mb-4" style="border: 1px solid #DCEBE8;">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <span class="fw-bold small" style="color: #0B4F4A;">&#128203; Informasi Pemeriksaan</span>
            <span id="w24EwsBadge" class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.68rem;">&bull; Kategori Kuning — Memerlukan Peninjauan</span>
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
                <div class="text-secondary" style="font-size: 0.7rem;">09:24 WIB (Sesi Pemeriksaan Pagi)</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted" style="font-size: 0.66rem;">Lokasi Titik Posyandu</div>
                <div class="fw-bold" style="color: #0B4F4A;">Anjungan</div>
                <div class="text-secondary" style="font-size: 0.7rem;">Desa Citarum, RW 04</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4 align-items-start">
        <div class="col-lg-6">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA;">
                <h2 class="h6 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Pilih Tanggal Konsultasi</h2>
                <p class="small text-secondary mb-3">Jika slot dokter hari ini penuh/tidak tersedia, pilih tanggal besok atau hari-hari berikutnya.</p>

                <div class="d-grid text-center small fw-bold text-secondary mb-2" style="grid-template-columns: repeat(7, 1fr); font-size: 0.7rem;">
                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                </div>
                <div class="d-grid gap-1 mb-3" style="grid-template-columns: repeat(7, 1fr);">
                    <?php
                        $days = [
                            ['d' => '', 'status' => 'empty'], ['d' => '', 'status' => 'empty'], ['d' => '', 'status' => 'empty'], ['d' => '', 'status' => 'empty'],
                            ['d' => 1, 'status' => 'past'], ['d' => 2, 'status' => 'past'], ['d' => 3, 'status' => 'past'],
                            ['d' => 4, 'status' => 'past'], ['d' => 5, 'status' => 'past'], ['d' => 6, 'status' => 'past'], ['d' => 7, 'status' => 'past'],
                            ['d' => 8, 'status' => 'today', 'label' => 'Kamis, 08 Oktober 2026 (Hari Ini)'],
                            ['d' => 9, 'status' => 'avail', 'label' => 'Jumat, 09 Oktober 2026 (Besok)'],
                            ['d' => 10, 'status' => 'avail', 'label' => 'Sabtu, 10 Oktober 2026'],
                            ['d' => 11, 'status' => 'off'],
                            ['d' => 12, 'status' => 'avail', 'label' => 'Senin, 12 Oktober 2026'],
                            ['d' => 13, 'status' => 'avail', 'label' => 'Selasa, 13 Oktober 2026'],
                            ['d' => 14, 'status' => 'avail', 'label' => 'Rabu, 14 Oktober 2026'],
                            ['d' => 15, 'status' => 'avail', 'label' => 'Kamis, 15 Oktober 2026'],
                            ['d' => 16, 'status' => 'avail', 'label' => 'Jumat, 16 Oktober 2026'],
                            ['d' => 17, 'status' => 'avail', 'label' => 'Sabtu, 17 Oktober 2026'],
                        ];
                    ?>
                    <?php foreach ($days as $day): ?>
                        <?php if ($day['status'] === 'empty'): ?>
                            <div></div>
                        <?php elseif ($day['status'] === 'past' || $day['status'] === 'off'): ?>
                            <button type="button" disabled class="btn btn-sm rounded-3 py-2 text-muted" style="background-color: #F4F6F6; border: none; min-height: auto; font-size: 0.76rem;">{{ $day['d'] }}</button>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm rounded-3 py-2 fw-semibold cal-day-btn {{ $day['status'] === 'today' ? 'active' : '' }}" data-day="{{ $day['d'] }}" data-label="{{ $day['label'] }}" style="min-height: auto; font-size: 0.76rem;">
                                <div>{{ $day['d'] }}</div>
                                <?php if ($day['status'] === 'today'): ?><div style="font-size: 0.52rem; line-height: 1;">Hari Ini</div><?php endif; ?>
                            </button>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="p-3 rounded-3 d-flex justify-content-between align-items-center" style="background-color: #E7F4F1;">
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 0.6rem; color: #0D655D;">Tanggal yang Dipilih</div>
                        <div id="selectedDateText" class="fw-bold small" style="color: #0B4F4A;">Kamis, 08 Oktober 2026 (Hari Ini)</div>
                    </div>
                    <span class="badge rounded-pill px-2 py-1 bg-white" style="color: #0D655D; font-size: 0.66rem;">&bull; Slot Aktif Tersedia</span>
                </div>
            </div>
        </div>

        <div class="col-lg-6 d-flex flex-column gap-3">
            <div class="bg-white rounded-4 p-4" style="border: 1px solid #E3ECEA;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 fw-bold font-serif-sehati mb-0" style="color: #0B4F4A;">Pembagian Jam Layanan &amp; Slot Video Call</h2>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.65rem;">Per Sesi 30 Menit</span>
                </div>
                <p class="small text-secondary mb-3" style="font-size: 0.74rem;">
                    <strong>08.00 – 12.00 WIB</strong> khusus pemeriksaan mandiri alat IoT. Konsultasi video call dokter dibuka pada <strong>13.00 – 16.00 WIB</strong>.
                </p>

                <div class="p-3 rounded-3 mb-3 d-flex justify-content-between align-items-center" style="background-color: #F4F7F6; border: 1px dashed #CBD5E1;">
                    <div>
                        <div class="fw-bold small" style="color: #334155;">&#9728; Sesi Pagi (08:00 – 12:00 WIB)</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">Khusus Pemeriksaan Mandiri Sensor IoT Only (Tanpa Video Call)</div>
                    </div>
                    <span class="badge rounded-pill px-2 py-1" style="background-color: #E2E8F0; color: #475569; font-size: 0.64rem;">Pemeriksaan Only</span>
                </div>

                <div class="fw-bold small mb-2" style="color: #0B4F4A;">&#128249; Pilih Slot Video Call Dokter (13:00 – 16:00 WIB):</div>
                <div class="row g-2" id="vcSlotsContainer"></div>

                <div id="doctorUnavailableNote" class="mt-3 p-2 rounded-3 small d-none" style="background-color: #FEF7E6; border: 1px solid #F5D08A; color: #92400E; font-size: 0.71rem;">
                    &#9432; Beberapa slot pada tanggal ini ditandai <strong>Dokter Tidak Tersedia</strong>. Anda dapat memilih slot lain yang masih terbuka atau memilih tanggal besok/lusa di rentang jam 13.00 – 16.00 WIB.
                </div>
            </div>
        </div>
    </div>

    <div class="rounded-4 p-4 mb-4" style="background-color: #E7F4F1; border: 1.5px solid #B5D5CE;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <div class="fw-bold small" style="color: #0B4F4A;">&#128197; Ringkasan Jadwal Konsultasi</div>
                <div class="text-secondary" style="font-size: 0.72rem;">Verifikasi rincian jadwal sebelum menyimpan jadwal Anda</div>
            </div>
            <span id="bookingConfirmBadge" class="badge rounded-pill px-3 py-1" style="background-color: #FEF0C7; color: #B54708; font-size: 0.68rem;">&bull; Status: Menunggu Konfirmasi Kiosk</span>
        </div>

        <div class="row g-3 small">
            <div class="col-6 col-md-3">
                <div class="text-uppercase fw-bold" style="font-size: 0.6rem; color: #4A6663;">Pasien Terdaftar</div>
                <div class="fw-bold" style="color: #0B4F4A;">Siti Aminah</div>
                <div class="text-secondary font-monospace" style="font-size: 0.68rem;">ID: RES-20261008-01</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-uppercase fw-bold" style="font-size: 0.6rem; color: #4A6663;">Tanggal Terpilih</div>
                <div id="summaryDateVal" class="fw-bold" style="color: #0B4F4A;">Kamis, 08 Oktober 2026</div>
                <div class="text-secondary" style="font-size: 0.68rem;">Puskesmas Citarum Raya</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-uppercase fw-bold" style="font-size: 0.6rem; color: #4A6663;">Sesi Jam Video Call</div>
                <div id="summaryTimeVal" class="fw-bold" style="color: #0B4F4A;">13:30 – 14:00 WIB</div>
                <div class="text-secondary" style="font-size: 0.68rem;">Estimasi durasi: 30 menit</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-uppercase fw-bold" style="font-size: 0.6rem; color: #4A6663;">Bilik Konsultasi</div>
                <div class="fw-bold" style="color: #0B4F4A;">Kios SEHATI 01</div>
                <div class="fw-semibold" style="color: #0D655D; font-size: 0.68rem;">&#127911; Pendampingan Kader Aktif</div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <a href="{{ route('warga.telemedicine.choose') }}" class="btn sehati-btn-soft px-4 py-2 rounded-3">
            &larr; Kembali Pilih Layanan
        </a>

        <button type="button" id="confirmScheduleBtn" class="btn sehati-btn-primary px-4 py-3 rounded-3">
            &#10003; Konfirmasi Jadwal Konsultasi
        </button>
    </div>
</div>

@push('styles')
<style>
    .cal-day-btn { background-color: #E7F4F1; color: #0B4F4A; border: 1px solid #C6E2DC; }
    .cal-day-btn.active { background-color: #0B4F4A !important; color: #FFFFFF !important; border-color: #0B4F4A !important; }
    .vc-slot-btn { background-color: #F4FAF9; color: #0B4F4A; border: 1px solid #C6E2DC; text-align: left; }
    .vc-slot-btn.active { background-color: #0B4F4A !important; color: #FFFFFF !important; border-color: #0B4F4A !important; }
    .vc-slot-btn:disabled { background-color: #FDF2F2 !important; color: #991B1B !important; border-color: #F3C6C6 !important; opacity: 0.85; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const level = sessionStorage.getItem('sehati_ews_level') || 'kuning';
    if (level === 'hijau') {
        const b = document.getElementById('w24EwsBadge');
        b.textContent = '• Kategori Hijau — Konsultasi Terjadwal';
        b.style.backgroundColor = '#D1FADF';
        b.style.color = '#027A48';
    }

    const baseSlots = [
        '13:00 – 13:30 WIB',
        '13:30 – 14:00 WIB',
        '14:00 – 14:30 WIB',
        '14:30 – 15:00 WIB',
        '15:00 – 15:30 WIB',
        '15:30 – 16:00 WIB'
    ];

    const blockedByDoctor = {
        '8': ['13:00 – 13:30 WIB', '14:30 – 15:00 WIB'],
        '9': ['15:00 – 15:30 WIB'],
        '10': [],
        '12': ['13:30 – 14:00 WIB'],
        '13': [],
        '14': ['14:00 – 14:30 WIB', '15:30 – 16:00 WIB'],
        '15': [], '16': [], '17': []
    };

    let selectedDay = '8';
    let selectedDateLabel = 'Kamis, 08 Oktober 2026 (Hari Ini)';
    let selectedTimeSlot = '13:30 – 14:00 WIB';

    function renderSlotsForDay(dayKey) {
        const blocked = blockedByDoctor[dayKey] || [];
        const container = document.getElementById('vcSlotsContainer');
        document.getElementById('doctorUnavailableNote').classList.toggle('d-none', blocked.length === 0);

        if (blocked.includes(selectedTimeSlot)) {
            const firstOpen = baseSlots.find(s => !blocked.includes(s));
            if (firstOpen) selectedTimeSlot = firstOpen;
        }

        container.innerHTML = baseSlots.map(slot => {
            const isBlocked = blocked.includes(slot);
            const isSelected = !isBlocked && slot === selectedTimeSlot;
            if (isBlocked) {
                return `<div class="col-6"><button type="button" disabled class="btn w-100 p-2 rounded-3 vc-slot-btn" style="min-height: auto;"><div class="fw-bold" style="font-size: 0.74rem;">${slot}</div><div style="font-size: 0.62rem;">&#10005; Dokter Tidak Tersedia</div></button></div>`;
            }
            return `<div class="col-6"><button type="button" class="btn w-100 p-2 rounded-3 vc-slot-btn ${isSelected ? 'active' : ''}" data-slot="${slot}" style="min-height: auto;"><div class="fw-bold" style="font-size: 0.74rem;">${slot}</div><div style="font-size: 0.62rem; opacity: 0.85;">${isSelected ? '✓ Terpilih (30 Menit)' : '• Tersedia (30 Menit)'}</div></button></div>`;
        }).join('');

        document.getElementById('summaryTimeVal').textContent = selectedTimeSlot;
        container.querySelectorAll('.vc-slot-btn:not(:disabled)').forEach(btn => {
            btn.addEventListener('click', () => {
                selectedTimeSlot = btn.dataset.slot;
                renderSlotsForDay(selectedDay);
            });
        });
    }

    document.querySelectorAll('.cal-day-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.cal-day-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedDay = btn.dataset.day;
            selectedDateLabel = btn.dataset.label;
            document.getElementById('selectedDateText').textContent = selectedDateLabel;
            document.getElementById('summaryDateVal').textContent = selectedDateLabel.replace(' (Hari Ini)', '').replace(' (Besok)', '');
            renderSlotsForDay(selectedDay);
        });
    });

    document.getElementById('confirmScheduleBtn').addEventListener('click', function () {
        sessionStorage.setItem('sehati_telemed_booking', JSON.stringify({
            dateLabel: selectedDateLabel.replace(' (Hari Ini)', '').replace(' (Besok)', ''),
            timeSlot: selectedTimeSlot
        }));
        const badge = document.getElementById('bookingConfirmBadge');
        badge.textContent = '✓ Jadwal Terkonfirmasi di Kios';
        badge.style.backgroundColor = '#D1FADF';
        badge.style.color = '#027A48';
        this.innerHTML = '&#10003; Jadwal Tersimpan — Menuju Status Peninjauan...';
        this.style.backgroundColor = '#0D655D';
        setTimeout(() => {
            window.location.href = "{{ route('warga.review.status') }}";
        }, 700);
    });

    renderSlotsForDay(selectedDay);
});
</script>
@endpush
@endsection