{{-- Rahmadevi: W05; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 980px;">
    {{-- MODE 1: Tampilan Konfirmasi Profil (W05) --}}
    <div id="w05ConfirmView">
        {{-- Header Banner Mint --}}
        <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
            <div>
                <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                    &bull; Tahap Pra-Pemeriksaan
                </span>
                <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Konfirmasi Profil Kesehatan</h1>
                <p class="mb-0 small" style="color: #4A6663; max-width: 540px;">
                    Silakan perbarui atau pastikan kembali data identitas serta catatan kondisi medis Anda sebelum melakukan pengukuran.
                </p>
            </div>
            <div class="d-none d-sm-block">
                <x-sehati-logo :height="88" />
            </div>
        </div>

        {{-- Kartu Utama Profil --}}
        <div class="bg-white rounded-4 p-4 p-lg-5" style="border: 1px solid #E3ECEA; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
            <div class="row g-4">
                {{-- Kolom Kiri: Identitas & Pendamping --}}
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="rounded-2 p-1 d-inline-flex" style="background-color: #E7F4F1; color: #0D655D;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2"/><path d="M15 12h2"/><path d="M7 16h10"/>
                            </svg>
                        </span>
                        <h2 class="h6 fw-bold mb-0" style="color: #0B4F4A;">Identitas &amp; Pendamping</h2>
                    </div>

                    <div class="p-3 p-md-4 rounded-4 mb-3" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
                        <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom" style="border-color: #DCE9E6 !important;">
                            <div class="position-relative">
                                <div id="w05Avatar" class="rounded-circle bg-white d-flex align-items-center justify-content-center fw-bold" style="width: 54px; height: 54px; color: #0B4F4A; border: 1px solid #D5E4E1; font-size: 1.15rem;">—</div>
                                <span class="position-absolute bottom-0 end-0 rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 18px; height: 18px; background-color: #0D655D; font-size: 0.6rem;">&#10003;</span>
                            </div>
                            <div>
                                <div id="w05Name" class="fw-bold" style="color: #0B4F4A; font-size: 1.05rem;">—</div>
                                <div id="w05AgeGender" class="small" style="color: #5C726F;">—</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 small mb-2" style="color: #0B4F4A; font-weight: 600;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
                            </svg>
                            <span id="w05Nik" class="font-monospace">—</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 small" style="color: #5C726F;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0D655D" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span id="w05Address">—</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-4 d-flex align-items-center gap-3" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
                        <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D; border: 1px solid #D5E4E1;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #647C79;">Informasi Pendamping</div>
                            <div id="w05Guardian" class="fw-bold small" style="color: #0B4F4A;">—</div>
                            <div id="w05PhoneHint" class="small text-secondary" style="font-size: 0.72rem;"></div>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Catatan Kondisi Medis --}}
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="rounded-2 p-1 d-inline-flex" style="background-color: #E7F4F1; color: #0D655D;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/>
                            </svg>
                        </span>
                        <h2 class="h6 fw-bold mb-0" style="color: #0B4F4A;">Catatan Kondisi Medis</h2>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <div class="p-3 rounded-4 d-flex align-items-center gap-3" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
                            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D; border: 1px solid #D5E4E1;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #647C79;">Riwayat Penyakit</div>
                                <div id="w05History" class="fw-bold small" style="color: #0B4F4A;">—</div>
                            </div>
                        </div>

                        <div class="p-3 rounded-4 d-flex align-items-center gap-3" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
                            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D; border: 1px solid #D5E4E1;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="4"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #647C79;">Obat Rutin</div>
                                <div id="w05Medication" class="fw-bold small" style="color: #0B4F4A;">—</div>
                            </div>
                        </div>

                        <div class="p-3 rounded-4 d-flex align-items-center gap-3" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
                            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D; border: 1px solid #D5E4E1;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #647C79;">Alergi</div>
                                <div id="w05Allergy" class="fw-bold small" style="color: #0B4F4A;">—</div>
                            </div>
                        </div>

                        <div class="p-3 rounded-4 d-flex align-items-center gap-3" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
                            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D; border: 1px solid #D5E4E1;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="5" r="2"/><path d="M12 9v11"/><path d="M9 14h6"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #647C79;">Kehamilan / Kondisi Khusus</div>
                                <div id="w05Condition" class="fw-bold small" style="color: #0B4F4A;">—</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <x-screening-form step="bind" title="Hubungkan sesi pemeriksaan">
            <a href="{{ route('warga.history.verify') }}">Autentikasi ulang sebelum menghubungkan sesi</a>
            <x-screening-input name="context_id" label="ID konteks" />
            <x-screening-input name="binding_code" label="Kode pengikatan dari petugas" />
            <button type="submit" class="btn sehati-btn-soft">Hubungkan sesi</button>
        </x-screening-form>

        {{-- Baris Tombol Aksi --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-1">
            <small class="text-secondary" style="font-size: 0.76rem;">Data profil &amp; riwayat kesehatan tidak disimpan ke sessionStorage sebelum persetujuan (consent).</small>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <button type="button" id="openInlineEditBtn" disabled class="btn sehati-btn-soft px-4 py-3 rounded-pill">
                    Ubah data belum tersedia
                </button>
                <a href="{{ route('warga.screening.symptoms') }}" class="btn sehati-btn-primary px-4 py-3 rounded-pill d-inline-flex align-items-center gap-2">
                    <span>Data sudah benar</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>

        <div class="mt-3 px-1">
            <a href="{{ route('warga.identity.choose') }}" class="btn sehati-btn-soft px-4 py-2 d-inline-flex align-items-center gap-2">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    {{-- MODE 2: Form Edit Profil Warga Awal (Inline tanpa verifikasi password / tanpa ke Akun) --}}

</div>
@endsection
