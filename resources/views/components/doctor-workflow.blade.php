@props(['mode'])
<div data-doctor-workflow="{{ $mode }}" data-visit="{{ is_string(request()->query('visit')) ? request()->query('visit') : '' }}">
    <section class="review-card rounded-4 p-4 mb-3 border bg-white">
        <p data-doctor-status role="status" class="small mb-2">Memuat data…</p>
        @if($mode === 'queue')
            <form data-queue-filter class="row g-2 mb-3">
                <div class="col-auto">
                    <label class="form-label" for="queue-status">Status peninjauan</label>
                    <select id="queue-status" name="status" class="form-select">
                        <option value="">Semua</option><option>PENDING</option><option>IN_REVIEW</option><option>COMPLETED</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label" for="queue-level">Prioritas EWS</label>
                    <select id="queue-level" name="level" class="form-select">
                        <option value="">Semua</option><option>RED</option><option>YELLOW</option><option>GREEN</option>
                    </select>
                </div>
                <div class="col-auto align-self-end"><button class="btn btn-outline-primary">Terapkan</button></div>
            </form>
            <div data-queue-list></div>
            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-outline-secondary" data-queue-page="-1" disabled>Sebelumnya</button>
                <button type="button" class="btn btn-outline-secondary" data-queue-page="1" disabled>Berikutnya</button>
            </div>
        @else
            <div data-doctor-content></div>
        @endif
    </section>
    @if(in_array($mode, ['detail','review','prescription','referral'], true))
        <nav class="d-flex flex-wrap gap-2 mb-3" data-doctor-links hidden>
            <a class="btn btn-outline-primary" href="{{ route('dokter.queue.index') }}">Antrean</a>
            <a class="btn btn-outline-primary" data-visit-link href="{{ route('dokter.queue.show') }}">Detail</a>
            <a class="btn btn-outline-primary" data-visit-link href="{{ route('dokter.history.show') }}">Resume kunjungan</a>
            <a class="btn btn-outline-primary" data-visit-link href="{{ route('dokter.review.edit') }}">Peninjauan</a>
            <a class="btn btn-outline-primary" data-visit-link href="{{ route('dokter.prescription.edit') }}">Resep</a>
            <a class="btn btn-outline-primary" data-visit-link href="{{ route('dokter.referral.edit') }}">Rujukan</a>
        </nav>
    @endif
    @if($mode === 'review')
        <form data-doctor-form class="review-card rounded-4 p-4 border bg-white" hidden>
            <h2 class="h6">Penilaian manual dokter</h2>
            @foreach(['assessment'=>'Penilaian','instructions'=>'Arahan','follow_up'=>'Tindak lanjut'] as $field=>$label)
                <label for="review-{{ $field }}" class="form-label">{{ $label }}</label>
                <textarea name="{{ $field }}" id="review-{{ $field }}" class="form-control mb-2" maxlength="2000"></textarea>
            @endforeach
            <label for="review-disposition" class="form-label">Keputusan tindak lanjut</label>
            <select name="disposition" id="review-disposition" class="form-select mb-2">
                <option value="">Pilih keputusan</option>
                <option value="ROUTINE">Tindak lanjut rutin</option><option value="DIRECT_ASSESSMENT">Penilaian langsung</option><option value="REFERRAL">Rujukan</option>
            </select>
            <label for="review-reason" class="form-label">Alasan koreksi</label>
            <input name="revision_reason" id="review-reason" maxlength="255" class="form-control mb-3">
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" value="START" disabled>Mulai peninjauan</button>
                <button class="btn btn-outline-primary" value="SAVE" disabled>Simpan draf</button>
                <button class="btn btn-primary" value="FINALIZE" disabled>Terbitkan arahan</button>
                <button class="btn btn-outline-primary" value="CORRECT" disabled>Koreksi arahan</button>
                <button class="btn btn-outline-secondary" value="COMPLETE_VISIT" disabled>Selesaikan kunjungan</button>
            </div>
        </form>
    @elseif($mode === 'prescription')
        <form data-doctor-form class="review-card rounded-4 p-4 border bg-white" hidden>
            <h2 class="h6">Simulasi Resep Digital Dokter — Tidak untuk Penebusan</h2>
            <div data-rx-items></div>
            <button type="button" data-rx-add class="btn btn-outline-secondary mb-3">Tambah item</button>
            <label for="rx-instructions" class="form-label">Instruksi resep</label>
            <textarea name="instructions" id="rx-instructions" class="form-control mb-2" maxlength="2000"></textarea>
            <label for="rx-reason" class="form-label">Alasan koreksi atau pembatalan</label>
            <input name="reason" id="rx-reason" maxlength="255" class="form-control mb-2">
            <label class="d-block mb-3"><input type="checkbox" name="confirmed"> Saya mengonfirmasi penerbitan resep simulasi</label>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary" value="DRAFT" disabled>Simpan draf</button>
                <button class="btn btn-primary" value="ISSUE" disabled>Terbitkan resep</button>
                <button class="btn btn-outline-primary" value="CORRECT" disabled>Buat draf koreksi</button>
                <button class="btn btn-outline-danger" value="CANCEL" disabled>Batalkan resep</button>
            </div>
        </form>
    @elseif($mode === 'referral')
        <form data-doctor-form class="review-card rounded-4 p-4 border bg-white" hidden>
            <h2 class="h6">Simulasi akademik rujukan</h2>
            <label for="referral-facility" class="form-label">Fasilitas simulasi</label>
            <input name="facility_name" id="referral-facility" maxlength="255" class="form-control mb-2">
            <label for="referral-reason" class="form-label">Alasan atau catatan tindak lanjut</label>
            <textarea name="reason" id="referral-reason" maxlength="2000" class="form-control mb-2"></textarea>
            <label for="referral-instructions" class="form-label">Arahan</label>
            <textarea name="instructions" id="referral-instructions" maxlength="2000" class="form-control mb-3"></textarea>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" value="RECORD" disabled>Catat rujukan simulasi</button>
                <button class="btn btn-outline-secondary" value="RESOLVE" disabled>Tandai tindak lanjut selesai</button>
                <button class="btn btn-outline-danger" value="CANCEL" disabled>Batalkan rujukan</button>
            </div>
        </form>
    @endif
</div>
