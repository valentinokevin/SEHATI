{{-- Temporary backend verification form; W28 final visual remains FE-A scope. --}}
@extends('layouts.app')
@section('title', 'Verifikasi riwayat')
@section('content')
<div class="sehati-card p-4 mx-auto" style="max-width:480px">
    <h1 class="h3">Verifikasi riwayat</h1>
    <p>Masukkan kata sandi akun yang sedang aktif untuk membuka riwayat.</p>
    <form method="POST" action="{{ route('warga.history.confirm') }}">
        @csrf
        <label for="password" class="form-label">Kata sandi</label>
        <input id="password" name="password" type="password" autocomplete="current-password" class="form-control" required maxlength="255">
        @error('password')<div class="text-danger">{{ $message }}</div>@enderror
        <button class="btn btn-primary w-100 mt-4">Verifikasi</button>
    </form>
    <a href="{{ route('warga.home') }}" class="btn btn-link mt-2">Kembali</a>
</div>
@endsection
