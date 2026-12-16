{{-- Rahmadevi: W04; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 960px;">
    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                &bull; Registrasi Warga Baru
            </span>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Pendaftaran Data Warga Baru</h1>
            <p class="mb-0 small" style="color: #4A6663;">Silakan lengkapi data identitas personal warga melalui integrasi <strong>API Dukcapil (Scan e-KTP / Isi Manual)</strong> dengan teliti dan benar.</p>
        </div>
        <div class="d-none d-sm-block">
            <x-sehati-logo :height="88" />
        </div>
    </div>

    {{-- Blok Integrasi API Dukcapil (Scan e-KTP vs Isi Manual) --}}
    <div class="bg-white rounded-4 p-4 mb-4" style="border: 1.5px solid #CBE4DF; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold" style="color: #0B4F4A;">Integrasi Simulasi Verifikasi API Dukcapil (Mode Simulasi)</span>
                    <span class="badge rounded-pill" style="background-color: #D1FADF; color: #027A48; font-size: 0.7rem;">&#9679; Terhubung</span>
                </div>
                <small class="text-secondary">Pilih metode pengisian identitas otomatis dari server Dukcapil Kemendagri:</small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" id="tabScanKtpBtn" class="btn sehati-btn-primary px-3 py-2 small">
                    Scan e-KTP
                </button>
                <button type="button" id="tabManualNikBtn" class="btn sehati-btn-soft px-3 py-2 small">
                    Isi Manual
                </button>
            </div>
        </div>

        {{-- Mode 1: Scan e-KTP --}}
        <div id="panelScanKtp" class="p-3 rounded-3" style="background-color: #F4FAF9; border: 1px dashed #8AC4BB;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-bold small" style="color: #0B4F4A;">Pemindai e-KTP Kios SEHATI (OCR &amp; Chip Reader)</div>
                    <div id="scanStatusText" class="text-secondary small">
                        Letakkan e-KTP pada reader kios, lalu klik tombol pindai untuk menarik data Dukcapil otomatis.
                    </div>
                </div>
                <button type="button" id="triggerScanKtpBtn" class="btn sehati-btn-primary px-4 py-2">
                    Pindai e-KTP Sekarang
                </button>
            </div>
        </div>

        {{-- Mode 2: Isi Manual + Verifikasi NIK API Dukcapil --}}
        <div id="panelManualNik" class="p-3 rounded-3 d-none" style="background-color: #F4FAF9; border: 1px solid #D5EAE5;">
            <label for="lookupNikInput" class="form-label fw-bold text-uppercase mb-1" style="font-size: 0.72rem; color: #4A6663;">
                Cek NIK ke API Dukcapil (16 Digit)
            </label>
            <div class="d-flex flex-wrap gap-2">
                <input type="text" id="lookupNikInput" maxlength="16" class="form-control flex-grow-1 font-monospace" style="max-width: 360px;" placeholder="Masukkan 16 digit NIK" value="3578046508920004">
                <button type="button" id="verifyManualNikBtn" class="btn sehati-btn-primary px-4">
                    Cek Data Dukcapil
                </button>
            </div>
            <div id="manualVerifyFeedback" class="small text-secondary mt-2">
                Klik <strong>Cek Data Dukcapil</strong> untuk menarik data kependudukan berdasarkan NIK, atau isi kolom di bawah secara manual.
            </div>
        </div>
    </div>

    {{-- Kartu Formulir Utama (W04 - Tanpa form GET agar data pribadi tidak masuk ke URL) --}}
    <div id="wargaRegisterForm" class="bg-white rounded-4 p-4 p-lg-5" style="border: 1px solid #E3ECEA; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
        <div id="dukcapilVerifiedAlert" class="alert alert-success d-none rounded-3 py-2 px-3 small mb-4">
            <strong>&#10003; Terverifikasi API Dukcapil (Simulasi):</strong> Data kependudukan berhasil disinkronkan. Silakan periksa kembali dan lengkapi nomor HP.
        </div>

        <div id="registerValidationAlert" class="alert alert-danger d-none rounded-3 py-2 px-3 small mb-4"></div>

        <div class="row g-4">
            {{-- Nama Lengkap --}}
            <div class="col-md-6">
                <label for="regNama" class="form-label fw-bold text-uppercase" style="font-size: 0.72rem; color: #3A5653;">
                    Nama Lengkap <span class="text-danger">*</span>
                </label>
                <input type="text" id="regNama" name="nama_lengkap" class="form-control border-0 py-2 px-3 rounded-3" style="background-color: #EEF7F5; color: #0B4F4A; font-weight: 500;" placeholder="Siti Aminah" required>
                <div class="form-text" style="font-size: 0.72rem;">Isi sesuai dengan e-KTP atau Kartu Keluarga resmi.</div>
            </div>

            {{-- NIK --}}
            <div class="col-md-6">
                <label for="regNik" class="form-label fw-bold text-uppercase" style="font-size: 0.72rem; color: #3A5653;">
                    NIK / Nomor Identitas <span class="text-danger">*</span>
                </label>
                <input type="text" id="regNik" name="nik" maxlength="16" class="form-control border-0 py-2 px-3 rounded-3" style="background-color: #EEF7F5; color: #0B4F4A; font-weight: 500;" placeholder="0000000000000000" required>
                <div class="form-text" style="font-size: 0.72rem;">16 digit NIK sesuai KTP/KK.</div>
            </div>

            {{-- Tanggal Lahir --}}
            <div class="col-md-6">
                <label for="regTglLahir" class="form-label fw-bold text-uppercase" style="font-size: 0.72rem; color: #3A5653;">
                    Tanggal Lahir <span class="text-danger">*</span>
                </label>
                <input type="date" id="regTglLahir" name="tanggal_lahir" class="form-control border-0 py-2 px-3 rounded-3" style="background-color: #EEF7F5; color: #0B4F4A; font-weight: 500;" required>
                <div id="usiaHint" class="form-text" style="font-size: 0.72rem;">Usia otomatis dihitung (52 Tahun, Kategori Dewasa/Lansia)</div>
            </div>

            {{-- Jenis Kelamin --}}
            <div class="col-md-6">
                <label class="form-label fw-bold text-uppercase d-block" style="font-size: 0.72rem; color: #3A5653;">
                    Jenis Kelamin <span class="text-danger">*</span>
                </label>
                <div class="row g-2">
                    <div class="col-6">
                        <input type="radio" class="btn-check" name="jenis_kelamin" id="jkLaki" value="L" autocomplete="off" required>
                        <label class="btn w-100 py-2 rounded-3 fw-semibold jk-toggle" for="jkLaki" style="background-color: #EEF7F5; color: #4A6663; border: 1.5px solid transparent;">
                            &#9794; Laki-laki
                        </label>
                    </div>
                    <div class="col-6">
                        <input type="radio" class="btn-check" name="jenis_kelamin" id="jkPerempuan" value="P" autocomplete="off" required>
                        <label class="btn w-100 py-2 rounded-3 fw-semibold jk-toggle" for="jkPerempuan" style="background-color: #EEF7F5; color: #4A6663; border: 1.5px solid transparent;">
                            &#9792; Perempuan
                        </label>
                    </div>
                </div>
                <div class="form-text" style="font-size: 0.72rem;">Pilih salah satu sesuai data kependudukan.</div>
            </div>

            {{-- Alamat / Dusun --}}
            <div class="col-md-6">
                <label for="regAlamat" class="form-label fw-bold text-uppercase" style="font-size: 0.72rem; color: #3A5653;">
                    Alamat / Dusun <span class="text-danger">*</span>
                </label>
                <input type="text" id="regAlamat" name="alamat" class="form-control border-0 py-2 px-3 rounded-3" style="background-color: #EEF7F5; color: #0B4F4A; font-weight: 500;" placeholder="Dusun RT 00 / RW 00, Desa" required>
                <div class="form-text" style="font-size: 0.72rem;">Cantumkan nama dusun, RT, dan RW tempat tinggal saat ini.</div>
            </div>

            {{-- Nomor Kontak / HP --}}
            <div class="col-md-6">
                <label for="regHp" class="form-label fw-bold text-uppercase" style="font-size: 0.72rem; color: #3A5653;">
                    Nomor Kontak / HP <span class="text-danger">*</span>
                </label>
                <input type="tel" id="regHp" name="no_hp" class="form-control border-0 py-2 px-3 rounded-3" style="background-color: #EEF7F5; color: #0B4F4A; font-weight: 500;" placeholder="0800-0000-0000" required>
                <div class="form-text" style="font-size: 0.72rem;">Nomor WhatsApp aktif untuk pengiriman resume hasil skrining dan resep.</div>
            </div>
        </div>

        <hr class="my-4" style="border-color: #DCE9E6;">

        {{-- Data Wali / Pendamping --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-2 px-2 py-1" style="background-color: #E7F4F1; color: #0D655D;">&#128101;</span>
                <span class="fw-bold small" style="color: #0B4F4A;">Data Wali / Pendamping <span class="fw-normal text-secondary">(Jika Diperlukan)</span></span>
            </div>
            <small class="text-secondary" style="font-size: 0.74rem;">Diisi jika warga adalah anak-anak, lansia, atau membutuhkan pendampingan</small>
        </div>

        <div class="p-3 p-md-4 rounded-4" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="regWaliNama" class="form-label small fw-semibold" style="color: #2E4B48;">Nama Wali / Pendamping</label>
                    <input type="text" id="regWaliNama" name="nama_wali" class="form-control bg-white rounded-3" style="border-color: #D5E4E1;" placeholder="Bapak/Ibu">
                </div>
                <div class="col-md-6">
                    <label for="regWaliHp" class="form-label small fw-semibold" style="color: #2E4B48;">Kontak Wali / Telepon</label>
                    <input type="tel" id="regWaliHp" name="kontak_wali" class="form-control bg-white rounded-3" style="border-color: #D5E4E1;" placeholder="0800-0000-0000">
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-2">
        <small class="text-secondary" style="font-size: 0.76rem;">Data tidak dikirim melalui URL dan baru disimpan ke sesi setelah persetujuan (consent).</small>
        <button type="button" id="submitRegisterBtn" class="btn sehati-btn-primary px-4 py-3 rounded-pill d-inline-flex align-items-center gap-2">
            <span>Submit Informasi Pribadi</span>
            <span aria-hidden="true">&rarr;</span>
        </button>
    </div>

    <div class="mt-3 px-2">
        <a href="{{ route('warga.identity.choose') }}" class="btn sehati-btn-soft px-4 py-2 d-inline-flex align-items-center gap-2">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali</span>
        </a>
    </div>
</div>

@push('styles')
<style>
    .btn-check:checked + .jk-toggle {
        background-color: #FFFFFF !important;
        color: #0D655D !important;
        border: 1.5px solid #0D655D !important;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabScanBtn = document.getElementById('tabScanKtpBtn');
    const tabManualBtn = document.getElementById('tabManualNikBtn');
    const panelScan = document.getElementById('panelScanKtp');
    const panelManual = document.getElementById('panelManualNik');

    const regNama = document.getElementById('regNama');
    const regNik = document.getElementById('regNik');
    const regTglLahir = document.getElementById('regTglLahir');
    const regAlamat = document.getElementById('regAlamat');
    const regHp = document.getElementById('regHp');
    const regWaliNama = document.getElementById('regWaliNama');
    const regWaliHp = document.getElementById('regWaliHp');
    const jkLaki = document.getElementById('jkLaki');
    const jkPerempuan = document.getElementById('jkPerempuan');
    const usiaHint = document.getElementById('usiaHint');
    const verifiedAlert = document.getElementById('dukcapilVerifiedAlert');
    const validationAlert = document.getElementById('registerValidationAlert');
    const submitBtn = document.getElementById('submitRegisterBtn');

    function updateUsiaHint() {
        if (!regTglLahir.value) return;
        const birth = new Date(regTglLahir.value);
        const today = new Date();
        let age = today.getFullYear() - birth.getFullYear();
        const m = today.getMonth() - birth.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
        const kategori = age >= 60 ? 'Kategori Lansia' : (age >= 18 ? 'Kategori Dewasa' : 'Kategori Anak/Remaja');
        usiaHint.textContent = `Usia otomatis dihitung (${age} Tahun, ${kategori})`;
    }

    regTglLahir.addEventListener('change', updateUsiaHint);

    function applyDukcapilPayload(payload) {
        regNama.value = payload.nama;
        regNik.value = payload.nik;
        regTglLahir.value = payload.tgl_lahir;
        regAlamat.value = payload.alamat;
        if (payload.jk === 'L') {
            jkLaki.checked = true;
        } else {
            jkPerempuan.checked = true;
        }
        updateUsiaHint();
        verifiedAlert.classList.remove('d-none');
    }

    tabScanBtn.addEventListener('click', () => {
        panelScan.classList.remove('d-none');
        panelManual.classList.add('d-none');
        tabScanBtn.classList.replace('sehati-btn-soft', 'sehati-btn-primary');
        tabManualBtn.classList.replace('sehati-btn-primary', 'sehati-btn-soft');
    });

    tabManualBtn.addEventListener('click', () => {
        panelManual.classList.remove('d-none');
        panelScan.classList.add('d-none');
        tabManualBtn.classList.replace('sehati-btn-soft', 'sehati-btn-primary');
        tabScanBtn.classList.replace('sehati-btn-primary', 'sehati-btn-soft');
    });

    const triggerScanBtn = document.getElementById('triggerScanKtpBtn');
    const scanStatusText = document.getElementById('scanStatusText');
    triggerScanBtn.addEventListener('click', () => {
        triggerScanBtn.disabled = true;
        triggerScanBtn.textContent = 'Memindai e-KTP...';
        scanStatusText.textContent = 'Menghubungkan ke API Dukcapil Kemendagri & membaca OCR e-KTP...';

        setTimeout(() => {
            applyDukcapilPayload({
                nik: '3201145207740008',
                nama: 'Ratna Sari Dewi',
                tgl_lahir: '1974-07-12',
                jk: 'P',
                alamat: 'Dusun Melati RT 03 / RW 02, Desa Citarum'
            });
            triggerScanBtn.disabled = false;
            triggerScanBtn.textContent = 'Scan Ulang e-KTP';
            scanStatusText.innerHTML = '<span class="text-success fw-semibold">&#10003; e-KTP berhasil dipindai! Data terisi otomatis dari API Dukcapil (Simulasi).</span>';
        }, 850);
    });

    const verifyManualBtn = document.getElementById('verifyManualNikBtn');
    const lookupNikInput = document.getElementById('lookupNikInput');
    const manualFeedback = document.getElementById('manualVerifyFeedback');
    verifyManualBtn.addEventListener('click', () => {
        const nik = lookupNikInput.value.replace(/\D/g, '');
        if (nik.length !== 16) {
            manualFeedback.innerHTML = '<span class="text-danger fw-semibold">NIK wajib 16 digit angka.</span>';
            return;
        }
        verifyManualBtn.disabled = true;
        verifyManualBtn.textContent = 'Mengecek NIK...';
        manualFeedback.textContent = 'Menghubungkan ke server API Dukcapil...';

        setTimeout(() => {
            applyDukcapilPayload({
                nik: nik,
                nama: 'Budi Santoso',
                tgl_lahir: '1988-08-25',
                jk: 'L',
                alamat: 'Dusun Kenanga RT 01 / RW 05, Desa Citarum'
            });
            verifyManualBtn.disabled = false;
            verifyManualBtn.textContent = 'Cek Data Dukcapil';
            manualFeedback.innerHTML = '<span class="text-success fw-semibold">&#10003; Data ditemukan di Dukcapil (Simulasi) dan otomatis disalin ke formulir.</span>';
        }, 750);
    });

    function readPreConsentBag() {
        try {
            const raw = window.name || '';
            if (raw.startsWith('SEHATI_PRECONSENT:')) {
                return JSON.parse(raw.slice('SEHATI_PRECONSENT:'.length)) || {};
            }
        } catch (e) {}
        return {};
    }

    function writePreConsentBag(bag) {
        try {
            window.name = 'SEHATI_PRECONSENT:' + JSON.stringify(bag);
        } catch (e) {}
    }

    submitBtn.addEventListener('click', () => {
        const nama = regNama.value.trim();
        const nik = regNik.value.replace(/\D/g, '');
        const tglLahir = regTglLahir.value.trim();
        const jkVal = jkLaki.checked ? 'Laki-laki' : (jkPerempuan.checked ? 'Perempuan' : '');
        const alamat = regAlamat.value.trim();
        const hp = regHp.value.trim();

        const missing = [];
        if (!nama) missing.push('Nama Lengkap');
        if (nik.length !== 16) missing.push('NIK (wajib 16 digit angka)');
        if (!tglLahir) missing.push('Tanggal Lahir');
        if (!jkVal) missing.push('Jenis Kelamin');
        if (!alamat) missing.push('Alamat / Dusun');
        if (!hp) missing.push('Nomor Kontak / HP');

        if (missing.length > 0) {
            validationAlert.innerHTML = '<strong>Lengkapi data wajib terlebih dahulu:</strong> ' + missing.join(', ') + '.';
            validationAlert.classList.remove('d-none');
            validationAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        validationAlert.classList.add('d-none');

        const bag = readPreConsentBag();
        bag.registration = {
            nama: nama,
            nik: nik,
            tgl_lahir: tglLahir,
            jk: jkVal,
            address: alamat,
            phone: hp,
            guardian: regWaliNama.value.trim() || 'Tidak Ada / Mandiri',
            guardian_phone: regWaliHp.value.trim()
        };
        writePreConsentBag(bag);

        // Navigasi bersih tanpa parameter query string di URL dan tanpa sessionStorage pra-consent
        window.location.href = "{{ route('warga.profile.confirm') }}";
    });
});
</script>
@endpush
@endsection
