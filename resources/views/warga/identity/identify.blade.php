{{-- Rahmadevi: W03; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<form data-screening-step="identify" data-next="{{ route('warga.profile.confirm') }}">
<div class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Banner Header Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; background-color: #6B8B86; color: #FFFFFF;">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
            </div>
            <div>
                <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                    &bull; Registrasi Warga
                </span>
                <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Selamat Datang di Kios SEHATI</h1>
                <p class="mb-0 small" style="color: #4A6663;">Pemeriksaan kesehatan rutin warga desa dengan mudah dan nyaman, didampingi kader Posyandu.</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="bg-white rounded-3 px-3 py-2 d-flex align-items-center gap-2 border" style="border-color: #D5EAE5 !important;">
                <div class="rounded-2 p-2" style="background-color: #E7F4F1; color: #0D655D;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>
                <div>
                    <div class="text-uppercase fw-bold" style="font-size: 0.62rem; color: #647C79;">Jadwal Hari Ini</div>
                    <div class="fw-bold small" style="color: #0B4F4A;">{{ now('Asia/Jakarta')->format('d/m/Y') }}</div>
                </div>
            </div>
            <div class="d-none d-md-block">
                <x-sehati-logo :height="84" />
            </div>
        </div>
    </div>

    <div class="row g-4 align-items-stretch">
        {{-- Kolom Kiri: Identifikasi Warga + Keypad --}}
        <div class="col-lg-7">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1px solid #E3ECEA; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
                <h2 class="h4 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Identifikasi Warga</h2>
                <p class="small mb-3" style="color: #5C726F; max-width: 260px;">Gunakan kode serah terima dan verifikasi sintetis dari petugas.</p>

                <div class="p-3 rounded-3 mb-3" style="background-color: #EEF7F5; border: 1px solid #D5EAE5;">
                    <x-screening-input name="context_id" label="ID konteks dari petugas" />
                    <x-screening-input name="handoff_token" label="Kode serah terima dari petugas" />
                    <x-screening-input name="fixture_id" label="Kode verifikasi sintetis" />
                    <label class="d-block mb-3"><input type="checkbox" name="accepted" value="yes" required> Saya menyetujui verifikasi identitas</label>
                    <button type="submit" class="btn sehati-btn-primary">Verifikasi identitas</button>
                </div>
                <a href="{{ route('warga.history.verify') }}">Autentikasi ulang sebelum menghubungkan sesi</a>
                <p class="small text-secondary mt-2" role="status" aria-live="polite"></p>
            </div>
        </div>

        {{-- Kolom Kanan: Kartu Warga Terverifikasi --}}
        <div class="col-lg-5">
            <div class="bg-white rounded-4 p-4 d-flex flex-column justify-content-between" style="border: 1px solid #E3ECEA; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
                <div>
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                        <span class="fw-bold text-uppercase font-serif-sehati" style="font-size: 0.72rem; color: #0D655D;">&bull; Kartu Warga Terverifikasi</span>
                        <span id="statusDukcapilBadge" class="badge rounded-pill px-2 py-1" style="background-color: #E7F4F1; color: #0D655D; font-size: 0.7rem;" data-identity-status>Menunggu verifikasi</span>
                    </div>

                    <div id="wargaFoundCard">
                        <div class="p-3 rounded-3 mb-3" style="background-color: #EEF7F5;">
                            <h3 data-identity-name class="h5 fw-bold" style="color: #0B4F4A;">Profil belum diverifikasi</h3>
                            <p data-identity-details class="small text-secondary mb-0"></p>
                        </div>
                    </div>
                    <button type="button" data-confirm-profile hidden class="btn sehati-btn-primary w-100 py-3">Konfirmasi dan lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
</div>
</form>
@endsection
