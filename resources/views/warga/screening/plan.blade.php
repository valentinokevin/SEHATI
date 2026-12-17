{{-- Rahmadevi: W08; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                &bull; Persiapan Pemeriksaan
            </span>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Rencana &amp; Panduan Persiapan Pemeriksaan</h1>
            <p class="mb-0 small" style="color: #4A6663;">Berikut urutan pemeriksaan IoT dan panduan persiapan fisik sebelum memulai pengukuran mandiri</p>
        </div>
        <div class="d-none d-sm-block">
            <x-sehati-logo :height="82" />
        </div>
    </div>

    {{-- Strip Identitas Warga Aktif --}}
    <div class="bg-white rounded-4 px-4 py-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="border: 1px solid #B5D5CE;">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px; background-color: #E7F4F1; color: #0B4F4A;">
                SA
            </div>
            <div>
                <div class="fw-bold small" style="color: #0B4F4A;">
                    Ibu Siti Aminah <span class="fw-normal text-secondary mx-1">&bull; 58 Tahun &bull; Perempuan</span>
                </div>
                <div class="text-secondary" style="font-size: 0.72rem;">
                    NIK: <span class="font-monospace">3201 1458 0266 0003</span> &nbsp;&bull;&nbsp; <span style="color: #0D655D;">Desa Sukamaju RT 02 / RW 04</span>
                </div>
            </div>
        </div>
        <span id="planComplaintBadge" class="badge rounded-pill px-3 py-2" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.74rem;">
            Keluhan Utama: Pusing / Sakit Kepala
        </span>
    </div>

    <div class="row g-4 align-items-stretch">
        {{-- Kolom Kiri: Urutan Pemeriksaan & Status Alat --}}
        <div class="col-lg-6">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1.5px solid #9ECAC3;">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h2 class="h5 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Urutan Pemeriksaan &amp; Status Alat</h2>
                        <p class="small text-secondary mb-0">Alat akan aktif berurutan sesuai alur skrining Posyandu terintegrasi.</p>
                    </div>
                    <span class="badge rounded-pill px-3 py-1 flex-shrink-0" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.68rem;">5 TAHAP IOT</span>
                </div>

                @php
                    $alatList = [
                        ['no' => 1, 'nama' => 'Tensimeter Digital Posyandu', 'ket' => 'Tekanan darah sistolik/diastolik & nadi'],
                        ['no' => 2, 'nama' => 'Pulse Oximeter Digital', 'ket' => 'Saturasi oksigen darah (SpO2) & denyut nadi'],
                        ['no' => 3, 'nama' => 'Termometer Inframerah Non-Kontak', 'ket' => 'Pengukuran suhu tubuh dahi (°C)'],
                        ['no' => 4, 'nama' => 'Timbangan Digital IoT', 'ket' => 'Pengukuran berat badan & perkiraan IMT'],
                        ['no' => 5, 'nama' => 'Pengukur Tinggi Ultrasonik', 'ket' => 'Sensor presisi tinggi badan otomatis'],
                    ];
                @endphp

                <div class="d-flex flex-column gap-2">
                    <?php foreach ($alatList as $alat): ?>
                        <div class="p-3 rounded-4 d-flex align-items-center justify-content-between gap-2" style="background-color: #E7F4F1;">
                            <div class="d-flex align-items-center gap-3">
                                <span class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0" style="width: 30px; height: 30px; background-color: #0B4F4A; font-size: 0.85rem;">
                                    {{ $alat['no'] }}
                                </span>
                                <div>
                                    <div class="fw-bold small" style="color: #0B4F4A;">{{ $alat['nama'] }}</div>
                                    <div class="text-secondary" style="font-size: 0.72rem;">{{ $alat['ket'] }}</div>
                                </div>
                            </div>
                            <span class="badge rounded-pill px-2 py-1 bg-white flex-shrink-0" style="color: #0D655D; font-size: 0.68rem;">
                                &bull; Alat Siap
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Panduan Persiapan Sebelum Pengukuran --}}
        <div class="col-lg-6">
            <div class="bg-white rounded-4 p-4 h-100 d-flex flex-column justify-content-between" style="border: 1.5px solid #9ECAC3;">
                <div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Panduan Persiapan Sebelum Pengukuran</h2>
                            <p class="small text-secondary mb-0">Ikuti langkah mudah berikut agar hasil pemeriksaan akurat dan valid.</p>
                        </div>
                        <span class="badge rounded-pill px-3 py-1 flex-shrink-0" style="background-color: #FDECEA; color: #B42318; font-size: 0.65rem;">WAJIB DIPERHATIKAN</span>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <div class="p-3 rounded-4 d-flex align-items-start gap-3" style="background-color: #E7F4F1;">
                            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 38px; height: 38px; color: #0D655D;">
                                &#129681;
                            </div>
                            <div>
                                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Posisi Duduk Santai &amp; Tenang</div>
                                <div class="text-secondary" style="font-size: 0.75rem; line-height: 1.45;">
                                    Duduk tegak santai di kursi anjungan kios, kedua telapak kaki menapak rata di lantai, dan beristirahatlah 2–3 menit sebelum manset tensimeter dipasang.
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-4 d-flex align-items-start gap-3" style="background-color: #E7F4F1;">
                            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 38px; height: 38px; color: #0D655D;">
                                &#129532;
                            </div>
                            <div>
                                <div class="fw-bold small mb-1" style="color: #0B4F4A;">Kebersihan Tangan &amp; Alat</div>
                                <div class="text-secondary" style="font-size: 0.75rem; line-height: 1.45;">
                                    Pastikan jari tangan kering dan bersih. Ambil tisu alkohol pada dispenser kios di sisi kanan untuk membersihkan ujung jari sebelum dipasang pulse oximeter.
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-4 d-flex align-items-center gap-3" style="background-color: #E7F4F1;">
                            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; color: #0D655D;">
                                &#128101;
                            </div>
                            <div>
                                <div class="fw-bold small" style="color: #0B4F4A;">Didampingi Kader Posyandu</div>
                                <div class="text-secondary" style="font-size: 0.75rem;">
                                    Kader bertugas siap membantu pemasangan sensor bila diperlukan.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pemutar Audio Panduan Suara --}}
                <div class="p-3 rounded-4 mt-3 d-flex align-items-center justify-content-between" style="background-color: #E7F4F1;">
                    <div class="d-flex align-items-center gap-3">
                        <button type="button" id="audioGuideBtn" class="btn rounded-circle d-flex align-items-center justify-content-center text-white p-0" style="width: 40px; height: 40px; min-height: auto; background-color: #0B4F4A;" aria-label="Putar panduan suara">
                            &#9654;
                        </button>
                        <div>
                            <div id="audioGuideTitle" class="fw-bold small" style="color: #0B4F4A;">Putar Panduan Menggunakan Suara</div>
                            <div id="audioGuideSub" class="text-secondary" style="font-size: 0.72rem;">Instruksi audio otomatis</div>
                        </div>
                    </div>
                    <span id="audioDurationBadge" class="badge rounded-pill bg-white px-2 py-1 font-monospace" style="color: #0D655D; font-size: 0.72rem;">00:00</span>
                    <audio id="panduanAudioPlayer" preload="metadata" src="{{ asset('audio/panduan-persiapan.mp3') }}"></audio>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-1">
        <a href="{{ route('warga.screening.consent') }}" class="btn sehati-btn-soft px-4 py-2 d-inline-flex align-items-center gap-2">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali</span>
        </a>

        <a href="{{ route('warga.screening.measurement') }}" class="btn sehati-btn-primary px-4 py-3 rounded-pill d-inline-flex align-items-center gap-2">
            <span>Saya Siap, Mulai Pengukuran</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const complaints = JSON.parse(sessionStorage.getItem('sehati_complaints') || 'null');
    if (complaints && complaints.primary) {
        const badge = document.getElementById('planComplaintBadge');
        if (badge) {
            badge.textContent = `Keluhan Tercatat: ${complaints.primary}`;
        }
    }

    const audioBtn = document.getElementById('audioGuideBtn');
    const audioTitle = document.getElementById('audioGuideTitle');
    const audioSub = document.getElementById('audioGuideSub');
    const durationBadge = document.getElementById('audioDurationBadge');
    const player = document.getElementById('panduanAudioPlayer');

    let hasCustomFile = false;
    let isSpeakingFallback = false;

    function formatSeconds(sec) {
        if (!isFinite(sec) || sec < 0) return '00:00';
        const m = Math.floor(sec / 60).toString().padStart(2, '0');
        const s = Math.floor(sec % 60).toString().padStart(2, '0');
        return `${m}:${s}`;
    }

    player.addEventListener('loadedmetadata', () => {
        hasCustomFile = true;
        durationBadge.textContent = formatSeconds(player.duration);
    });

    player.addEventListener('timeupdate', () => {
        if (hasCustomFile && !player.paused) {
            const sisa = Math.max(0, player.duration - player.currentTime);
            durationBadge.textContent = formatSeconds(sisa);
        }
    });

    player.addEventListener('ended', () => {
        audioBtn.innerHTML = '&#9654;';
        audioTitle.textContent = 'Putar Panduan Menggunakan Suara';
        durationBadge.textContent = formatSeconds(player.duration);
    });

    audioBtn.addEventListener('click', () => {
        if (hasCustomFile) {
            if (player.paused) {
                player.play();
                audioBtn.innerHTML = '&#10074;&#10074;';
                audioTitle.textContent = 'Memutar Instruksi Suara Panduan...';
            } else {
                player.pause();
                audioBtn.innerHTML = '&#9654;';
                audioTitle.textContent = 'Panduan Dijeda (Klik untuk Lanjut)';
            }
            return;
        }

        if ('speechSynthesis' in window) {
            if (isSpeakingFallback) {
                window.speechSynthesis.cancel();
                isSpeakingFallback = false;
                audioBtn.innerHTML = '&#9654;';
                audioTitle.textContent = 'Putar Panduan Menggunakan Suara';
                return;
            }
            const teksPanduan = 'Selamat datang di Kios Kesehatan SEHATI. Sebelum memulai pengukuran, silakan duduk tegak santai di kursi anjungan, pastikan kedua telapak kaki menapak rata di lantai, dan bersihkan ujung jari menggunakan tisu alkohol.';
            const utterance = new SpeechSynthesisUtterance(teksPanduan);
            utterance.lang = 'id-ID';
            utterance.rate = 0.95;

            utterance.onend = () => {
                isSpeakingFallback = false;
                audioBtn.innerHTML = '&#9654;';
                audioTitle.textContent = 'Putar Panduan Menggunakan Suara';
            };

            isSpeakingFallback = true;
            audioBtn.innerHTML = '&#10074;&#10074;';
            audioTitle.textContent = 'Memutar Instruksi Suara Panduan...';
            audioSub.textContent = 'Suara panduan aktif';
            window.speechSynthesis.speak(utterance);
        }
    });
});
</script>
@endpush
@endsection