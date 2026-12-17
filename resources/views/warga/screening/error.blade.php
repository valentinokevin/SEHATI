{{-- Rahmadevi: W11; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100 py-2" style="max-width: 680px;">
    <div class="bg-white rounded-4 p-4 p-md-5 shadow" style="border: 1.5px solid #DCEBE8;">
        {{-- Header Modal Kendala --}}
        <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #FEF0C7; color: #B54708; font-size: 1.25rem;">
                    &#9888;
                </div>
                <div>
                    <h1 class="h4 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Pengukuran Mengalami Kendala</h1>
                    <p class="small text-secondary mb-0">
                        Data dari sensor belum berhasil terbaca dengan baik. Anda dapat mencoba kembali atau meminta bantuan kader Posyandu.
                    </p>
                </div>
            </div>
            <a href="{{ route('warga.screening.validate') }}" class="btn btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-height: auto; background-color: #F4F7F6; color: #4A6360;" aria-label="Tutup">
                &#10005;
            </a>
        </div>

        {{-- Kotak Informasi Kendala --}}
        <div class="p-3 p-md-4 rounded-4 mb-4" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <span class="text-uppercase fw-bold" style="font-size: 0.68rem; color: #4A6663;">Informasi Kendala</span>
                <select id="errorDeviceSelector" class="form-select form-select-sm w-auto rounded-pill fw-semibold" style="background-color: #FEF0C7; color: #B54708; border-color: #F5D08A; font-size: 0.72rem;">
                    <option value="tensimeter">Alat: Tensimeter Digital</option>
                    <option value="oksimeter">Alat: Oksimeter Digital (SpO₂)</option>
                    <option value="termometer">Alat: Termometer Inframerah</option>
                    <option value="antropometri">Alat: Timbangan &amp; Tinggi Badan</option>
                </select>
            </div>

            <div class="row g-3 small">
                <div class="col-6">
                    <div class="text-muted" style="font-size: 0.7rem;">Parameter</div>
                    <div id="errParamText" class="fw-bold" style="color: #0D655D;">Tensimeter Digital (TD)</div>
                </div>
                <div class="col-6">
                    <div class="text-muted" style="font-size: 0.7rem;">Perangkat</div>
                    <div id="errDeviceText" class="fw-bold text-dark">Omron HEM-7156 Bluetooth</div>
                </div>
                <div class="col-6">
                    <div class="text-muted" style="font-size: 0.7rem;">Status</div>
                    <div class="fw-semibold" style="color: #B54708;">&bull; Pembacaan Tidak Stabil</div>
                </div>
                <div class="col-6">
                    <div class="text-muted" style="font-size: 0.7rem;">Waktu</div>
                    <div class="fw-bold text-dark">{{ now()->translatedFormat('d F Y, H:i') }} WIB</div>
                </div>
            </div>
        </div>

        {{-- Apa yang mungkin terjadi --}}
        <div class="mb-4">
            <div class="fw-bold small mb-2" style="color: #0B4F4A;">Apa yang mungkin terjadi?</div>
            <div class="d-flex flex-column gap-2" id="errCausesList">
                <div class="p-2 px-3 rounded-3 d-flex align-items-center gap-3" style="background-color: #F8FBFA; border: 1px solid #E5EFED;">
                    <span class="badge rounded-2" style="background-color: #E7F4F1; color: #0B4F4A;">1</span>
                    <span id="errCause1" class="small text-secondary">Posisi manset atau sensor belum terpasang tepat pada tubuh.</span>
                </div>
                <div class="p-2 px-3 rounded-3 d-flex align-items-center gap-3" style="background-color: #F8FBFA; border: 1px solid #E5EFED;">
                    <span class="badge rounded-2" style="background-color: #E7F4F1; color: #0B4F4A;">2</span>
                    <span id="errCause2" class="small text-secondary">Perangkat atau sensor belum membaca data dengan stabil.</span>
                </div>
                <div class="p-2 px-3 rounded-3 d-flex align-items-center gap-3" style="background-color: #F8FBFA; border: 1px solid #E5EFED;">
                    <span class="badge rounded-2" style="background-color: #E7F4F1; color: #0B4F4A;">3</span>
                    <span id="errCause3" class="small text-secondary">Pengguna bergerak atau berbicara selama proses pengukuran berlangsung.</span>
                </div>
            </div>
        </div>

        {{-- Langkah yang dapat dilakukan --}}
        <div class="p-3 p-md-4 rounded-4 mb-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
            <div class="fw-bold small mb-2" style="color: #0B4F4A;">&#10003; Langkah yang dapat dilakukan:</div>
            <ul class="small mb-0 ps-3" style="color: #2E4B48; line-height: 1.65;">
                <li>Pastikan alat atau sensor sudah terpasang dengan benar sesuai panduan.</li>
                <li>Pastikan posisi tubuh tenang dan rileks selama pengukuran.</li>
                <li>Hindari bergerak atau berbicara selama proses sensor bekerja.</li>
                <li>Tunggu hingga lampu indikator sensor siap digunakan kembali.</li>
            </ul>
        </div>

        <div class="small text-secondary mb-4" style="font-size: 0.74rem;">
            &#9432; Jika kendala masih terjadi, silakan minta bantuan kader Posyandu terdekat.
        </div>

        {{-- Tombol Aksi --}}
        <div class="d-grid gap-2">
            <a href="{{ route('warga.screening.measurement') }}" class="btn sehati-btn-primary py-3">
                &#8635; Coba Ukur Ulang
            </a>
            <div class="row g-2">
                <div class="col-6">
                    <a href="{{ route('warga.emergency.help') }}" class="btn bg-white border w-100 py-2 fw-semibold small" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
                        &#128101; Minta Bantuan Kader
                    </a>
                </div>
                <div class="col-6">
                    <a href="{{ route('warga.screening.validate') }}" class="btn bg-white border w-100 py-2 fw-semibold small" style="color: #0B4F4A; border-color: #D5E4E1 !important;">
                        &#128203; Catat Belum Tersedia
                    </a>
                </div>
            </div>
            <div class="text-center mt-2">
                <a href="{{ route('warga.screening.validate') }}" class="small text-secondary text-decoration-none">Kembali ke Pemeriksaan</a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const devices = {
        tensimeter: {
            param: 'Tensimeter Digital (Tekanan Darah)',
            device: 'Omron HEM-7156 Bluetooth',
            c1: 'Manset tensimeter terpasang terlalu longgar atau terhalang lengan baju tebal.',
            c2: 'Posisi lengan belum sejajar dengan ketinggian jantung saat pengukuran.',
            c3: 'Lengan bergerak atau warga berbicara saat manset memompa udara.'
        },
        oksimeter: {
            param: 'Oksimeter Digital (SpO₂)',
            device: 'Pulse Oximeter Fingertip',
            c1: 'Posisi ujung jari belum masuk penuh ke dalam sensor klip oksimeter.',
            c2: 'Jari tangan terlalu dingin, basah, atau terdapat cat kuku.',
            c3: 'Jari bergerak atau sensor terlepas selama proses pembacaan sinyal.'
        },
        termometer: {
            param: 'Termometer Inframerah (°C)',
            device: 'Non-Contact Infrared Sensor',
            c1: 'Jarak sensor dahi terlalu jauh (> 5 cm) atau terlalu dekat.',
            c2: 'Dahi tertutup rambut, kerudung, atau keringat berlebih.',
            c3: 'Kepala bergerak sebelum bunyi indikator pembacaan selesai.'
        },
        antropometri: {
            param: 'Timbangan & Tinggi Badan',
            device: 'Load Cell & Ultrasonic Stadiometer',
            c1: 'Posisi kaki belum berdiri tegak di tengah pijakan timbangan.',
            c2: 'Tumit dan punggung belum menempel lurus pada tiang pengukur tinggi.',
            c3: 'Beban tubuh berpindah-pindah sebelum angka timbangan stabil.'
        }
    };

    const selector = document.getElementById('errorDeviceSelector');

    function renderDeviceError(key) {
        const d = devices[key] || devices.tensimeter;
        selector.value = key in devices ? key : 'tensimeter';
        document.getElementById('errParamText').textContent = d.param;
        document.getElementById('errDeviceText').textContent = d.device;
        document.getElementById('errCause1').textContent = d.c1;
        document.getElementById('errCause2').textContent = d.c2;
        document.getElementById('errCause3').textContent = d.c3;
    }

    selector.addEventListener('change', () => renderDeviceError(selector.value));

    const urlParam = new URLSearchParams(window.location.search).get('alat');
    const savedDev = JSON.parse(sessionStorage.getItem('sehati_error_device') || '{}');
    const initialKey = urlParam || savedDev.key || 'tensimeter';
    renderDeviceError(initialKey);
});
</script>
@endpush
@endsection