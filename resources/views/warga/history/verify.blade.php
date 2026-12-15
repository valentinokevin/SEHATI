{{-- Rahmadevi: W28; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100 my-auto" style="max-width: 680px;">
    <div class="bg-white rounded-4 p-4 p-md-5 shadow-sm" style="border: 1.5px solid #B5D5CE;">
        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.72rem; color: #0D655D;">
            SEHATI / W28
        </div>
        <h1 class="h2 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Verifikasi Akses Riwayat</h1>
        <p class="small text-secondary mb-4">Data kesehatan bersifat pribadi. Lakukan verifikasi kembali sebelum membuka riwayat.</p>

        <div class="rounded-4 p-4 mb-4" style="background-color: #EBF6F4; border: 1px solid #CBE4DF;">
            <div class="fw-bold small mb-3" style="color: #0B4F4A;">Informasi / Formulir</div>

            <div class="row g-3 mb-3">
                <div class="col-6">
                    <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #5C6F6D;">IDENTITAS</div>
                    <div class="fw-bold fs-6" style="color: #163E3A;">Siti Aminah</div>
                </div>
                <div class="col-6">
                    <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #5C6F6D;">NIK (SEBAGIAN)</div>
                    <div class="fw-bold fs-6 font-monospace" style="color: #163E3A;">3201 &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; 0003</div>
                </div>
            </div>

            <div class="mb-3">
                <label for="historyPinInput" class="form-label text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: #5C6F6D;">
                    VERIFIKASI AKSES
                </label>
                <input type="text" id="historyPinInput" class="form-control form-control-lg rounded-3" value="0003" placeholder="Masukkan 4 digit akhir NIK / kode verifikasi kader" style="border-color: #B5D5CE; font-size: 0.95rem;">
                <div class="form-text" style="font-size: 0.72rem;">Masukkan 4 digit akhir NIK (<strong>0003</strong>) atau kode bantuan kader.</div>
            </div>

            <p class="small text-secondary mb-2" style="font-size: 0.76rem; line-height: 1.5;">
                Pada layanan kios ini verifikasi merupakan otorisasi mandiri warga. Kader membantu penggunaan, bukan membuka data tanpa izin warga.
            </p>
            <div id="verifyErrorAlert" class="fw-semibold small" style="color: #B42318; font-size: 0.76rem;">
                Jika verifikasi gagal, pengguna tetap berada pada layar ini.
            </div>
        </div>

        <div class="d-flex justify-content-center gap-3">
            <a href="{{ route('warga.home') }}" class="btn px-4 py-3 rounded-3 fw-semibold" style="background-color: #E7F4F1; color: #0B4F4A;">
                Batal
            </a>
            <button type="button" id="verifyOpenHistoryBtn" class="btn sehati-btn-primary px-4 py-3 rounded-3">
                Verifikasi &amp; Buka Riwayat
            </button>
        </div>

        <div class="text-center text-secondary mt-4" style="font-size: 0.72rem;">
            SEHATI &bull; Layanan Kesehatan Desa Terintegrasi
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputEl = document.getElementById('historyPinInput');
    const errEl = document.getElementById('verifyErrorAlert');

    document.getElementById('verifyOpenHistoryBtn').addEventListener('click', () => {
        const val = inputEl.value.trim();
        if (val.length < 4) {
            errEl.textContent = '✕ Verifikasi gagal: masukkan minimal 4 digit akhir NIK (0003) atau kode kader.';
            inputEl.focus();
            return;
        }
        window.location.href = "{{ route('warga.history.index') }}";
    });
});
</script>
@endpush
@endsection