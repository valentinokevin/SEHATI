@extends('layouts.app')
@section('title','Masuk Warga')
@section('content')
<div class="sehati-card p-4 mx-auto" style="max-width:480px">
    <h1 class="h3">Masuk Warga</h1>
    <form method="POST" action="{{ route('warga.login.store') }}">@csrf
        <label for="nik" class="form-label">NIK sintetis</label>
        <input id="nik" name="nik" type="text" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" autocomplete="off" class="form-control" required>
        @error('nik')<div class="text-danger">{{ $message }}</div>@enderror
        <label for="password" class="form-label mt-3">Kata sandi</label>
        <input id="password" name="password" type="password" autocomplete="current-password" class="form-control" required>
        @error('password')<div class="text-danger">{{ $message }}</div>@enderror
        <button class="btn btn-primary w-100 mt-4">Masuk</button>
    </form>
    <p class="small text-secondary mt-3">Demonstrasi akademik. Gunakan identitas sintetis, bukan NIK asli.</p>
    <a href="{{ route('login') }}">Masuk sebagai petugas</a>
</div>
<x-enrollment-form />
@endsection
