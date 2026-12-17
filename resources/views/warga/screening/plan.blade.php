{{-- Rahmadevi: W08; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<form data-screening-step="plan" data-next="{{ route('warga.screening.measurement') }}">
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

    <div class="bg-white rounded-4 p-3 mb-4 border">
        <div class="row g-3">
            <div class="col-md-3"><x-screening-input name="version" label="Versi profil (0 untuk profil awal)" type="number" /></div>
            <div class="col-md-3"><x-screening-input name="pregnancy" label="Sedang hamil" :choices="['yes'=>'Ya','no'=>'Tidak']" /></div>
            <div class="col-md-3"><x-screening-input name="postpartum" label="Pascapersalinan" :choices="['yes'=>'Ya','no'=>'Tidak']" /></div>
            <div class="col-md-3"><x-screening-input name="special" label="Kondisi khusus" :choices="['yes'=>'Ada','no'=>'Tidak ada']" /></div>
        </div>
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
                                &bull; Sesuai rencana kios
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
                        <button type="button" id="audioGuideBtn" aria-pressed="false" class="btn rounded-circle d-flex align-items-center justify-content-center text-white p-0" style="width: 40px; height: 40px; min-height: auto; background-color: #0B4F4A;" aria-label="Putar panduan suara">
                            &#9654;
                        </button>
                        <div>
                            <div id="audioGuideTitle" class="fw-bold small" style="color: #0B4F4A;">Putar Panduan Menggunakan Suara</div>
                            <div id="audioGuideSub" class="text-secondary" style="font-size: 0.72rem;">Dengarkan petunjuk persiapan</div>
                        </div>
                    </div>
                    <span id="audioDurationBadge" class="badge rounded-pill bg-white px-2 py-1 font-monospace" style="color: #0D655D; font-size: 0.72rem;">—</span>
                    <audio id="panduanAudioPlayer" preload="metadata" src="{{ asset('audio/panduan-persiapan.mp3') }}"></audio>
                </div>
            </div>
        </div>
    </div>

<p class="small text-secondary mt-2" role="status" aria-live="polite"></p>
        {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-1">
        <a href="{{ route('warga.screening.consent') }}" class="btn sehati-btn-soft px-4 py-2 d-inline-flex align-items-center gap-2">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali</span>
        </a>

        <button type="submit" class="btn sehati-btn-primary px-4 py-3 rounded-pill d-inline-flex align-items-center gap-2">
            <span>Saya Siap, Mulai Pengukuran</span>
            <span aria-hidden="true">&rarr;</span>
        </button>
    </div>
</div>
</form>
@endsection
