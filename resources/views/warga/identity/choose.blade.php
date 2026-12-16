{{-- Rahmadevi: W02; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 860px;">
    <div class="text-center mb-5">
        <h1 class="fw-bold mb-2" style="color: #0B4F4A; font-size: clamp(1.8rem, 3vw, 2.35rem);">Pilih Status Pengguna</h1>
        <p class="mx-auto mb-0" style="color: #4D6663; max-width: 470px; font-size: 1.02rem; line-height: 1.5;">
            Apakah Anda sudah pernah melakukan pemeriksaan kesehatan di Kios SEHATI sebelumnya?
        </p>
    </div>

    <div class="row g-4 justify-content-center">
        {{-- Kartu Kiri: Sudah Pernah Periksa --}}
        <div class="col-md-6">
            <div class="h-100 bg-white rounded-4 p-4 p-lg-5 text-center d-flex flex-column align-items-center justify-content-between" style="border: 1.5px solid #D3DCDA; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
                <div>
                    <div class="mx-auto mb-3 rounded-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #E7F4F1; color: #0B4F4A;">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <polyline points="16 11 18 13 22 9"/>
                        </svg>
                    </div>
                    <h2 class="h4 fw-bold mb-2" style="color: #0B4F4A;">Sudah Pernah Periksa</h2>
                    <p class="small mx-auto mb-4" style="color: #5C726F; max-width: 260px; line-height: 1.5;">
                        Warga yang sudah terdaftar dan memiliki data pemeriksaan sebelumnya
                    </p>
                </div>
                <a href="{{ route('warga.identity.identify') }}" class="btn sehati-btn-primary w-100 py-3">
                    Sudah Pernah Periksa &rarr;
                </a>
            </div>
        </div>

        {{-- Kartu Kanan: Pengguna Baru --}}
        <div class="col-md-6">
            <div class="h-100 bg-white rounded-4 p-4 p-lg-5 text-center d-flex flex-column align-items-center justify-content-between" style="border: 1.5px solid #D3DCDA; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
                <div>
                    <div class="mx-auto mb-3 rounded-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #E7F4F1; color: #0B4F4A;">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <line x1="19" y1="8" x2="19" y2="14"/>
                            <line x1="22" y1="11" x2="16" y2="11"/>
                        </svg>
                    </div>
                    <h2 class="h4 fw-bold mb-2" style="color: #0B4F4A;">Pengguna Baru</h2>
                    <p class="small mx-auto mb-4" style="color: #5C726F; max-width: 260px; line-height: 1.5;">
                        Warga yang baru pertama kali melakukan pemeriksaan di SEHATI
                    </p>
                </div>
                <a href="{{ route('warga.identity.register') }}" class="btn sehati-btn-primary w-100 py-3">
                    Pengguna Baru &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.sehatiClearSessionStorage === 'function') {
        window.sehatiClearSessionStorage();
    } else {
        Object.keys(sessionStorage).forEach(k => {
            if (k.startsWith('sehati_')) sessionStorage.removeItem(k);
        });
    }
});
</script>
@endpush
@endsection