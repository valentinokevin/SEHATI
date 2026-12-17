<!doctype html>
<html lang="id" @auth data-sehati-session-page="true" @endauth>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'SEHATI') | SEHATI</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body>
<nav class="navbar navbar-dark px-3"><a class="navbar-brand fw-bold" href="{{ route('warga.home') }}">SEHATI</a><div class="d-flex gap-2 align-items-center">@auth<a class="btn btn-outline-light" href="{{ route('dashboard') }}">Beranda akun</a><form method="POST" action="{{ route('logout') }}" data-screening-logout>@csrf<button class="btn btn-outline-light">Keluar</button></form>@else<a class="btn btn-outline-light" href="{{ route('warga.login') }}">Masuk Warga</a><a class="btn btn-outline-light" href="{{ route('login') }}">Masuk Petugas</a>@endauth</div></nav>
<main class="container py-4"><div class="alert alert-warning" role="note"><strong>Demonstrasi akademik.</strong> Gunakan data sintetis saja. Bukan layanan medis nyata.</div>@auth
<details class="mb-3"><summary class="fw-semibold">Navigasi kerangka (pengembangan)</summary><div class="d-flex flex-wrap gap-2 mt-2">@foreach(config('screens') as $routeName => $item) @if($item['role'] === auth()->user()->role->value && $routeName !== 'dokter.login')<a class="btn btn-outline-secondary btn-sm" href="{{ route($routeName) }}">{{ $item['codes'] }}</a>@endif @endforeach</div></details>
@endauth
@yield('content')</main>
<footer class="container pb-4 text-secondary small">SEHATI · Kelompok 2 · Universitas Airlangga · 2026</footer>
</body></html>
