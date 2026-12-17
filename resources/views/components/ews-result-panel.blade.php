@props(['visit' => null, 'revision' => null, 'processing' => false])
<section data-ews-screen data-visit="{{ $visit }}" data-revision="{{ $revision }}" class="mx-auto" style="max-width: 1020px;">
    <div data-ews-panel class="rounded-4 p-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3"
        style="background-color: #E7F4F1; border: 1.5px solid #B5D5CE;">
        <div>
            <h1 data-ews-title class="h2 fw-bold font-serif-sehati mb-2">Hasil EWS</h1>
            <p data-ews-description role="status" class="small mb-2">Memuat hasil pemeriksaan…</p>
            <p data-ews-revision class="small mb-0"></p>
        </div>
        <x-sehati-logo :height="68" class="d-none d-md-block" />
    </div>
    <div class="bg-white rounded-4 border p-4 mb-3">
        <h2 class="h5">Hasil pengukuran</h2>
        <ul data-ews-measurements class="mb-0"></ul>
    </div>
    <div class="bg-white rounded-4 border p-4 mb-3">
        <h2 class="h5">Temuan dan bukti yang diperlukan</h2>
        <ul data-ews-findings class="mb-0"></ul>
    </div>
    <div class="d-flex gap-2">
        <p data-ews-help hidden class="alert alert-danger mb-0" role="alert">Segera minta bantuan petugas kios.</p>
        <button data-ews-refresh type="button" class="btn sehati-btn-soft">Muat ulang hasil</button>
        @if($processing)
            <a data-ews-result-link hidden href="{{ route('warga.ews.result') }}" class="btn sehati-btn-primary">Lihat hasil</a>
        @endif
    </div>
</section>
