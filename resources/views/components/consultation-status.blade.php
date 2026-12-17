@props(['doctor' => false])
<section class="rounded-4 p-4 border bg-white" data-consultation data-appointment="{{ is_string(request()->query('appointment')) ? request()->query('appointment') : '' }}">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
        <h2 class="h5 fw-bold mb-0">Sesi konsultasi</h2>
        <span class="badge text-bg-secondary">Simulasi akademik</span>
    </div>
    <div class="rounded-3 bg-light p-4 mb-3">
        <p class="mb-2">Ruang simulasi video</p>
        <p data-consultation-status role="status" class="mb-0">Memuat status reservasi…</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-primary" data-consultation-action="JOIN" disabled>Masuk sesi simulasi</button>
        <button type="button" class="btn btn-outline-secondary" data-consultation-refresh>Periksa status</button>
        <button type="button" class="btn btn-outline-danger" data-consultation-action="CANCEL" disabled>Batalkan reservasi</button>
        @if($doctor)
            <button type="button" class="btn btn-outline-secondary" data-consultation-action="NO_SHOW" disabled>Tandai tidak hadir</button>
            <button type="button" class="btn btn-primary" data-consultation-action="COMPLETE" disabled>Selesaikan konsultasi</button>
        @endif
    </div>
    @if(!$doctor)
        <a data-consultation-instructions hidden class="btn btn-outline-primary mt-3" href="{{ route('warga.review.instructions') }}">Lihat arahan dokter</a>
    @endif
    @if($doctor)
        <label class="form-label mt-3" for="consultation-notes">Catatan simulasi</label>
        <textarea class="form-control" id="consultation-notes" data-consultation-notes maxlength="2000"></textarea>
    @endif
</section>
