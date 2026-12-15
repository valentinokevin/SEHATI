{{-- Rahmadevi: W31; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100 my-auto" style="max-width: 720px;">
    <div class="bg-white rounded-4 p-4 p-md-5 shadow-sm" style="border: 1.5px solid #B5D5CE;">
        <div class="text-uppercase fw-bold mb-1" style="font-size: 0.72rem; color: #0D655D;">
            SEHATI / W31
        </div>
        <h1 class="h2 fw-bold font-serif-sehati mb-2" style="color: #0B4F4A;">Form Edit Profil Warga</h1>
        <p class="small text-secondary mb-4">Perbarui nomor kontak aktif, wali pendamping, dan alamat domisili. Data identitas KTP dan rekam klinis tervalidasi hanya dapat diubah oleh petugas kesehatan.</p>

        <div class="rounded-4 p-4 mb-4" style="background-color: #EBF6F4; border: 1px solid #CBE4DF;">
            <div class="fw-bold small mb-3" style="color: #0B4F4A;">Informasi Kontak &amp; Domisili Warga</div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="editPhoneInput" class="form-label text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: #5C6F6D;">
                        NOMOR KONTAK / WHATSAPP WALI
                    </label>
                    <input type="text" id="editPhoneInput" class="form-control rounded-3 fw-semibold" value="0812-9843-7162" style="border-color: #B5D5CE; color: #163E3A;">
                </div>
                <div class="col-md-6">
                    <label for="editGuardianInput" class="form-label text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: #5C6F6D;">
                        NAMA WALI / PENDAMPING RESMI
                    </label>
                    <input type="text" id="editGuardianInput" class="form-control rounded-3 fw-semibold" value="Bpk. Ahmad Sobari" style="border-color: #B5D5CE; color: #163E3A;">
                </div>
                <div class="col-md-6">
                    <label for="editGuardianRelInput" class="form-label text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: #5C6F6D;">
                        HUBUNGAN DENGAN WALI
                    </label>
                    <select id="editGuardianRelInput" class="form-select rounded-3 fw-semibold" style="border-color: #B5D5CE; color: #163E3A;">
                        <option value="Anak Kandung" selected>Anak Kandung</option>
                        <option value="Pasangan (Suami/Istri)">Pasangan (Suami/Istri)</option>
                        <option value="Kerabat Serumah">Kerabat Serumah</option>
                        <option value="Kader Pendamping">Kader Pendamping</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="editConditionInput" class="form-label text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: #5C6F6D;">
                        PREFERENSI PENDAMPINGAN KIOS
                    </label>
                    <select id="editConditionInput" class="form-select rounded-3 fw-semibold" style="border-color: #B5D5CE; color: #163E3A;">
                        <option value="Mobilitas Mandiri dengan Pendampingan Ringan" selected>Mobilitas Mandiri (Pendampingan Ringan)</option>
                        <option value="Mandiri Penuh">Mandiri Penuh</option>
                        <option value="Membutuhkan Pendampingan Kader Posyandu">Membutuhkan Pendampingan Kader Posyandu</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="editAddressInput" class="form-label text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: #5C6F6D;">
                        ALAMAT DOMISILI LENGKAP (DUSUN / RT / RW)
                    </label>
                    <input type="text" id="editAddressInput" class="form-control rounded-3 fw-semibold" value="Dusun Citarum RT 02 / RW 04, Desa Sukamaju, Kec. Jonggol, Kab. Bogor" style="border-color: #B5D5CE; color: #163E3A;">
                </div>
            </div>

            <div class="p-3 rounded-3 bg-white small text-secondary mb-0" style="border: 1px solid #D5EAE5; font-size: 0.73rem; line-height: 1.5;">
                &#128274; <strong>Perlindungan Integritas Data Medis:</strong> Identitas KTP (NIK, Tanggal Lahir) serta catatan klinis terverifikasi (Riwayat Penyakit, Obat Rutin, dan Alergi) dikunci dari pengubahan mandiri dan hanya dapat diperbarui oleh Kader Posyandu atau Dokter Puskesmas saat pemeriksaan.
            </div>
        </div>

        <div class="d-flex justify-content-center gap-3">
            <a href="{{ route('warga.history.index') }}" class="btn px-4 py-3 rounded-3 fw-semibold" style="background-color: #E7F4F1; color: #0B4F4A;">
                Batal
            </a>
            <button type="button" id="saveProfileChangesBtn" class="btn sehati-btn-primary px-4 py-3 rounded-3">
                Simpan Perubahan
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
    const existing = JSON.parse(sessionStorage.getItem('sehati_warga_profile') || 'null');
    if (existing) {
        if (existing.phone) document.getElementById('editPhoneInput').value = existing.phone;
        if (existing.guardian) document.getElementById('editGuardianInput').value = existing.guardian;
        if (existing.guardianRel) document.getElementById('editGuardianRelInput').value = existing.guardianRel;
        if (existing.condition) document.getElementById('editConditionInput').value = existing.condition;
        if (existing.address) document.getElementById('editAddressInput').value = existing.address;
    }

    document.getElementById('saveProfileChangesBtn').addEventListener('click', function () {
        const payload = {
            phone: document.getElementById('editPhoneInput').value.trim(),
            guardian: document.getElementById('editGuardianInput').value.trim(),
            guardianRel: document.getElementById('editGuardianRelInput').value,
            condition: document.getElementById('editConditionInput').value,
            address: document.getElementById('editAddressInput').value.trim()
        };
        sessionStorage.setItem('sehati_warga_profile', JSON.stringify(payload));
        this.textContent = '✓ Perubahan Tersimpan...';
        this.style.backgroundColor = '#0D655D';
        setTimeout(() => {
            window.location.href = "{{ route('warga.history.index') }}";
        }, 500);
    });
});
</script>
@endpush
@endsection