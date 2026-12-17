@extends('layouts.warga')
@section('title', $screen['title'])
@section('content')
<x-enrollment-banner />
<div class="bg-white border rounded-4 p-4 mx-auto" style="max-width: 980px;">
    <p>Pendaftaran kios dimulai sebelum masuk akun.</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn sehati-btn-primary">Keluar untuk mendaftar</button>
    </form>
    <a href="{{ route('warga.identity.choose') }}" class="btn sehati-btn-soft mt-3">Kembali</a>
</div>
@endsection
