<x-enrollment-banner />
<x-screening-form step="enrollment" title="Pendaftaran Warga Baru" :next="route('warga.login')">
    <div class="rounded-3 p-3 mb-3" style="background-color: #F4FAF9; border: 1px dashed #8AC4BB;">
    <h2 class="h6">Verifikasi identitas sintetis</h2>
    <button type="submit" name="operation" value="begin" class="btn sehati-btn-soft mb-3">Mulai pasangan kios</button>
    <x-screening-input name="pairing_id" label="ID pasangan" />
    <x-screening-input name="pairing_code" label="Kode dari petugas" />
    <x-screening-input name="fixture_id" label="Kode verifikasi identitas sintetis" />
    <p class="small">Verifikasi menggunakan identitas simulasi dan persetujuan identitas untuk pendaftaran kios.</p>
    <label class="d-block mb-3"><input type="checkbox" name="accepted" value="yes"> Saya menyetujui verifikasi identitas</label>
    <button type="submit" name="operation" value="verify" class="btn sehati-btn-soft mb-3">Verifikasi</button>
    </div>
    <h2 class="h6">Kredensial akun baru</h2>
    <x-screening-input type="password" name="password" label="Kata sandi baru" />
    <x-screening-input type="password" name="password_confirmation" label="Ulangi kata sandi" />
    <button type="submit" name="operation" value="complete" class="btn sehati-btn-primary">Buat akun</button>
</x-screening-form>
