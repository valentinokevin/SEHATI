{{-- Rahmadevi: W01; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<div class="mx-auto w-100" style="max-width: 860px;">
    <div class="text-center px-4 py-5 px-md-5 rounded-4" style="background-color: #E7F4F1; border: 1px solid #D3EAE5; box-shadow: 0 8px 24px rgba(11, 79, 74, 0.05);">
        <div class="mb-3">
            <x-sehati-logo :height="112" />
        </div>

        <h1 class="fw-bold mx-auto mb-3" style="color: #0B4F4A; font-size: clamp(1.85rem, 3.4vw, 2.65rem); line-height: 1.18; max-width: 540px;">
            Selamat Datang di Kios Kesehatan SEHATI
        </h1>

        <p class="mx-auto mb-4" style="max-width: 520px; color: #2D4A47; font-size: 1.02rem; line-height: 1.55;">
            SEHATI adalah alat pemeriksaan kesehatan berbasis IoT untuk posyandu dan warga pedesaan.<br>
            Pengecekan telemedisin langsung bersama tenaga medis
        </p>

        @auth
            @if(auth()->user()->role->value === 'WARGA')
                <a href="{{ route('warga.identity.choose') }}" class="btn sehati-btn-primary px-5 py-3 d-inline-flex align-items-center gap-2 shadow-sm" style="font-size: 1.05rem;">
                    <span>Mulai Pemeriksaan</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            @else
                <div class="alert alert-warning d-inline-block mb-0">Akun aktif saat ini bukan role WARGA.</div>
            @endif
        @else
            <a href="{{ route('warga.login') }}" class="btn sehati-btn-primary px-5 py-3 d-inline-flex align-items-center gap-2 shadow-sm" style="font-size: 1.05rem;">
                <span>Aktifkan Layanan Kios</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        @endauth
    </div>
</div>
@endsection