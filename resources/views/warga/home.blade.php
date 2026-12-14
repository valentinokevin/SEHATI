{{-- Rahmadevi: W01; pertahankan route dan kontrak. --}}
@extends('layouts.app')
@section('title', $screen['title'])
@section('content')
<x-screen-shell :screen="$screen"><p>Selamat datang di kios kesehatan SEHATI.</p>@auth @if(auth()->user()->role->value === 'WARGA')<a class="btn btn-primary" href="{{ route('warga.identity.choose') }}">Mulai melihat kerangka</a>@endif @else<a class="btn btn-primary" href="{{ route('warga.login') }}">Masuk akun demo</a>@endauth</x-screen-shell>
@endsection
