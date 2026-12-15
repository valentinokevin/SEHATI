@extends('layouts.app')
@section('title','Masuk')
@section('content')
<div class="sehati-card p-4 mx-auto" style="max-width:480px"><h1 class="h3">Masuk Petugas</h1><form method="POST" action="{{ route('login.store') }}">@csrf
<label for="email" class="form-label">Email</label><input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" class="form-control" required>@error('email')<div class="text-danger">{{ $message }}</div>@enderror
<label for="password" class="form-label mt-3">Kata sandi</label><input id="password" name="password" type="password" autocomplete="current-password" class="form-control" required>@error('password')<div class="text-danger">{{ $message }}</div>@enderror
<button class="btn btn-primary w-100 mt-4">Masuk</button></form><p class="small text-secondary mt-3">Akun sintetis dibuat oleh backend melalui seeder lokal.</p><a href="{{ route('warga.login') }}">Masuk sebagai Warga</a></div>
@endsection
