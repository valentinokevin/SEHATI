@extends('layouts.warga')
@section('title', $screen['title'])
@section('content')
<div class="mx-auto w-100" style="max-width: 1060px;">
    <div class="rounded-4 bg-light p-4 mb-4">
        <div class="small fw-bold">PORTAL WARGA / LAYANAN TELEMEDICINE</div>
        <h1 class="h4 fw-bold font-serif-sehati mb-0">Konsultasi Dokter &amp; Warga</h1>
    </div>
    @isset($appointments)
        <section class="rounded-4 p-4 border bg-white">
            <h2 class="h5">Reservasi konsultasi Anda</h2>
            @forelse($appointments as $appointment)
                <a class="d-block py-2" href="{{ route('warga.telemedicine.session', ['appointment' => $appointment->id]) }}">
                    {{ $appointment->start_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}–{{ $appointment->end_at->setTimezone('Asia/Jakarta')->format('H:i') }} WIB
                </a>
            @empty
                <p>Belum ada reservasi aktif.</p>
            @endforelse
        </section>
    @else
        <x-consultation-status />
    @endisset
    <a class="btn sehati-btn-soft mt-3" href="{{ route('warga.appointment.slots') }}">Kembali ke jadwal</a>
</div>
@endsection
