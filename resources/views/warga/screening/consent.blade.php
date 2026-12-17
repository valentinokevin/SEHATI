{{-- Rahmadevi: W07; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 980px;">
    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                &bull; Persetujuan Tindakan Skrining
            </span>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Persetujuan Pemeriksaan Kesehatan</h1>
            <p class="mb-0 small" style="color: #4A6663; max-width: 520px;">
                Silakan baca dan berikan persetujuan tindakan skrining kesehatan secara manual sebelum memulai pengukuran tanda vital.
            </p>
        </div>
        <div class="d-none d-sm-block">
            <x-sehati-logo :height="88" />
        </div>
    </div>

    {{-- Bingkai Lembar Persetujuan --}}
    <div class="bg-white rounded-4 p-4" style="border: 1.5px solid #B5D5CE;">
        {{-- Strip Judul Lembar --}}
        <div class="p-3 rounded-3 mb-4 d-flex align-items-center gap-3" style="background-color: #EFF7F6;">
            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-white" style="width: 38px; height: 38px; background-color: #0B4F4A;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="12" y1="8" x2="12" y2="14"/><line x1="9" y1="11" x2="15" y2="11"/>
                </svg>
            </div>
            <div>
                <div class="fw-bold small" style="color: #0B4F4A;">Lembar Persetujuan Tindakan Medis Ringkas (Simulasi)</div>
                <div class="text-secondary" style="font-size: 0.72rem;">Alur Persetujuan Warga &bull; Mode Demonstrasi Antarmuka SEHATI</div>
            </div>
        </div>

        {{-- Grid 4 Bagian --}}
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="p-4 rounded-3 h-100" style="background-color: #E7F4F1;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #0D655D;">Bagian 01</div>
                            <div class="fw-bold small" style="color: #0B4F4A;">Tujuan Skrining</div>
                        </div>
                    </div>
                    <p class="small mb-0" style="color: #36524F; line-height: 1.55;">
                        Pemeriksaan tanda vital awal menggunakan sensor IoT untuk membantu pemantauan kesehatan warga dan triase awal oleh kader/dokter (bukan pengganti diagnosis medis langsung).
                    </p>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-4 rounded-3 h-100" style="background-color: #E7F4F1;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #0D655D;">Bagian 02</div>
                            <div class="fw-bold small" style="color: #0B4F4A;">Data yang Dikumpulkan</div>
                        </div>
                    </div>
                    <p class="small mb-0" style="color: #36524F; line-height: 1.55;">
                        Data identitas warga, keluhan kesehatan, serta hasil pengukuran sensor (tekanan darah, saturasi oksigen/SpO<sub>2</sub>, nadi, suhu tubuh, berat, dan tinggi badan).
                    </p>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-4 rounded-3 h-100" style="background-color: #E7F4F1;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #0D655D;">Bagian 03</div>
                            <div class="fw-bold small" style="color: #0B4F4A;">Privasi &amp; Keamanan Data</div>
                        </div>
                    </div>
                    <p class="small mb-0" style="color: #36524F; line-height: 1.55;">
                        Data sesi hanya disimpan sementara pada sesi browser setelah Anda mencentang persetujuan di bawah ini, dan otomatis dihapus saat sesi ditutup atau berganti pasien.
                    </p>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-4 rounded-3 h-100" style="background-color: #E7F4F1;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="rounded-circle bg-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; color: #0D655D;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #0D655D;">Bagian 04</div>
                            <div class="fw-bold small" style="color: #0B4F4A;">Persetujuan Warga / Wali</div>
                        </div>
                    </div>
                    <p class="small mb-0" style="color: #36524F; line-height: 1.55;">
                        Pernyataan bahwa warga atau wali pendamping memberikan persetujuan secara sadar tanpa paksaan untuk dilakukan serangkaian pengukuran alat IoT Posyandu.
                    </p>
                </div>
            </div>
        </div>

        {{-- Kotak Pernyataan Persetujuan (TIDAK otomatis tercentang) --}}
        <label for="consentCheckbox" class="p-3 rounded-3 d-flex align-items-center gap-3 mb-0" style="background-color: #E7F4F1; cursor: pointer; border: 1.5px solid #9EC8C0;">
            <input type="checkbox" id="consentCheckbox" class="form-check-input m-0" style="width: 24px; height: 24px; accent-color: #0B4F4A;">
            <span class="fw-bold small" style="color: #0B4F4A;">
                Saya (warga / wali pendamping) telah membaca, memahami, dan menyetujui dilakukannya pemeriksaan kesehatan ini secara sadar.
            </span>
        </label>
        <div id="consentWarningText" class="small text-danger mt-2">
            - Silakan centang kotak persetujuan di atas terlebih dahulu untuk mengaktifkan tombol lanjut.
        </div>
    </div>

    {{-- Baris Tombol Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-1">
        <a href="{{ route('warga.home') }}" id="cancelConsentBtn" class="btn px-4 py-2 rounded-pill fw-semibold" style="background-color: #E7F4F1; color: #B42318;">
            &#10005; Batalkan Pemeriksaan
        </a>

        <button type="button" id="consentNextBtn" disabled class="btn sehati-btn-primary px-4 py-3 rounded-pill d-inline-flex align-items-center gap-2 opacity-50">
            <span>Saya Setuju &amp; Lanjut</span>
            <span aria-hidden="true">&rarr;</span>
        </button>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chk = document.getElementById('consentCheckbox');
    const nextBtn = document.getElementById('consentNextBtn');
    const warningText = document.getElementById('consentWarningText');
    const cancelBtn = document.getElementById('cancelConsentBtn');

    function readPreConsentBag() {
        try {
            const raw = window.name || '';
            if (raw.startsWith('SEHATI_PRECONSENT:')) {
                return JSON.parse(raw.slice('SEHATI_PRECONSENT:'.length)) || {};
            }
        } catch (e) {}
        return {};
    }

    function clearWargaSessionData() {
        Object.keys(sessionStorage).forEach(k => {
            if (k.startsWith('sehati_')) sessionStorage.removeItem(k);
        });
        if ((window.name || '').startsWith('SEHATI_PRECONSENT:')) {
            window.name = '';
        }
    }

    chk.addEventListener('change', () => {
        if (chk.checked) {
            nextBtn.disabled = false;
            nextBtn.classList.remove('opacity-50');
            warningText.classList.add('d-none');
        } else {
            nextBtn.disabled = true;
            nextBtn.classList.add('opacity-50');
            warningText.classList.remove('d-none');
        }
    });

    cancelBtn.addEventListener('click', () => {
        clearWargaSessionData();
    });

    nextBtn.addEventListener('click', () => {
        if (!chk.checked) return;

        const bag = readPreConsentBag();
        sessionStorage.setItem('sehati_consent_granted', 'true');

        // Simpan ke sessionStorage HANYA SETELAH pengguna mencentang persetujuan (consent)
        if (bag.registration || bag.profileOverride) {
            const mergedProfile = Object.assign({}, bag.registration || {}, bag.profileOverride || {}, { consented: true });
            sessionStorage.setItem('sehati_warga_profile', JSON.stringify(mergedProfile));
        }

        if (bag.complaints) {
            sessionStorage.setItem('sehati_complaints', JSON.stringify(bag.complaints));
            if (bag.complaints.hasDanger) {
                sessionStorage.setItem('sehati_ews_level', 'merah');
            }
        }

        if ((window.name || '').startsWith('SEHATI_PRECONSENT:')) {
            window.name = '';
        }

        window.location.href = "{{ route('warga.screening.plan') }}";
    });
});
</script>
@endpush
@endsection
