@extends('layouts.warga')
@section('title', 'Status Penyimpanan dan Pengiriman')
@section('content')
<section class="mx-auto bg-white border rounded-4 p-4 shadow-sm" style="max-width: 720px; color: #0B4F4A;"
    data-sync-status data-visit="{{ $visit }}" data-context-url="{{ route('api.v1.f31.context') }}"
    data-status-base="{{ url('/api/v1/visits') }}" data-send-url="{{ url('/api/v1/sync/events') }}">
    <h1 class="h4 font-serif-sehati">Status Penyimpanan dan Pengiriman</h1>
    <p class="small">Antrean gateway simulasi untuk data sintetis. Waktu pengambilan asli dipisahkan dari waktu penerimaan SEHATI.</p>
    <div class="border rounded-3 p-3 mb-3">
        <h2 class="h6">Antrean lokal</h2>
        <p data-sync-message role="status">Memeriksa sesi dan kunjungan.</p>
        <ul data-sync-queue></ul>
        <fieldset data-sync-controls hidden>
            <label for="synthetic-event" class="form-label">Event JSON gateway sintetis</label>
            <textarea id="synthetic-event" data-sync-event class="form-control mb-2" rows="4" maxlength="4096" autocomplete="off" spellcheck="false"></textarea>
            <button data-sync-save type="button" class="btn btn-light mb-3">Simpan lokal</button>
            <label for="gateway-token" class="form-label">Token gateway sekali pakai di halaman ini</label>
            <input id="gateway-token" data-sync-token type="password" autocomplete="off" class="form-control mb-2">
            <button data-sync-send type="button" class="btn btn-light">Kirim antrean</button>
            <button data-sync-discard type="button" class="btn btn-outline-danger">Buang antrean</button>
        </fieldset>
    </div>
    <div class="border rounded-3 p-3">
        <h2 class="h6">Konfirmasi server SEHATI dan mock RME</h2>
        <form data-sync-receipt-form class="mb-3">
            <label for="sync-receipt-id" class="form-label">Periksa konfirmasi berdasarkan UUID event</label>
            <div class="d-flex gap-2">
                <input id="sync-receipt-id" name="sync-receipt-id" data-sync-receipt-id class="form-control" required maxlength="36" autocomplete="off">
                <button type="submit" class="btn btn-light">Periksa UUID</button>
            </div>
        </form>
        <p data-sync-receipt-result role="status"></p>
        <a data-sync-reauth href="{{ route('warga.history.verify') }}" hidden>Verifikasi kata sandi riwayat</a>
        <ul data-sync-server></ul>
        <a data-sync-more hidden>Lihat status sebelumnya</a>
    </div>
    <a class="btn btn-light mt-3" href="{{ route('warga.emergency.help') }}">Bantuan</a>
</section>
@endsection
