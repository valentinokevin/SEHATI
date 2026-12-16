{{-- Rahmadevi: W28; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100 my-auto" style="max-width: 680px;">
    <div class="bg-white rounded-4 p-4 p-md-5 shadow-sm" style="border: 1.5px solid #B5D5CE;">
        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.72rem; color: #0D655D;">
            SEHATI / W28
        </div>
        <h1 class="h2 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Verifikasi riwayat</h1>
        <p class="small text-secondary mb-4">Data kesehatan bersifat pribadi. Masukkan kata sandi akun Anda untuk membuka riwayat pemeriksaan atau mengubah profil.</p>

        <form method="POST" action="{{ route('warga.history.confirm') }}" class="m-0">
            @csrf

            <div class="rounded-4 p-4 mb-4" style="background-color: #EBF6F4; border: 1px solid #CBE4DF;">
                <div class="fw-bold small mb-3" style="color: #0B4F4A;">Otorisasi Keamanan Akun Warga</div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #5C6F6D;">IDENTITAS AKUN</div>
                        <div class="fw-bold fs-6" style="color: #163E3A;">{{ auth()->user()->name ?? 'Siti Aminah' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #5C6F6D;">NIK / USERNAME</div>
                        <div class="fw-bold fs-6 font-monospace" style="color: #163E3A;">{{ auth()->user()->username ?? '3201 •••• •••• 0003' }}</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="historyPasswordInput" class="form-label text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: #5C6F6D;">
                        KATA SANDI AKUN <span class="text-danger">*</span>
                    </label>
                    <input
                        type="password"
                        id="historyPasswordInput"
                        name="password"
                        class="form-control form-control-lg rounded-3 @error('password') is-invalid @enderror"
                        placeholder="Masukkan kata sandi akun warga"
                        autocomplete="current-password"
                        required
                        style="border-color: #B5D5CE; font-size: 0.95rem;">
                    @error('password')
                        <div class="invalid-feedback d-block fw-semibold">{{ $message }}</div>
                    @enderror
                </div>

                <p class="small text-secondary mb-0" style="font-size: 0.76rem; line-height: 1.5;">
                    Verifikasi kata sandi dilakukan langsung oleh server SEHATI sebelum membuka riwayat medis pribadi Anda.
                </p>
            </div>

            <div class="d-flex justify-content-center gap-3">
                <a href="{{ route('warga.home') }}" class="btn px-4 py-3 rounded-3 fw-semibold" style="background-color: #E7F4F1; color: #0B4F4A;">
                    Batal
                </a>
                <button type="submit" class="btn sehati-btn-primary px-4 py-3 rounded-3">
                    Verifikasi &amp; Buka Riwayat
                </button>
            </div>
        </form>

        <div class="text-center text-secondary mt-4" style="font-size: 0.72rem;">
            SEHATI &bull; Layanan Kesehatan Desa Terintegrasi
        </div>
    </div>
</div>
@endsection