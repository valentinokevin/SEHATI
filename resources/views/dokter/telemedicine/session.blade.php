@extends('layouts.app')
@section('title', $screen['title'])
@section('content')
@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
@include('dokter.partials.telemedicine-styles')
<div class="doctor-dashboard doctor-review doctor-telemedicine">
    @include('dokter.partials.navbar')
    <div class="review-content">
        <header class="review-page-header">
            <div class="review-breadcrumb">PORTAL DOKTER / TELEMEDICINE</div>
            <h1>Sesi Telemedicine</h1>
        </header>
        <x-consultation-status :doctor="true" />
        <a class="btn btn-outline-secondary mt-3" href="{{ route('dokter.appointment.index') }}">Kembali ke jadwal</a>
    </div>
</div>
@endsection
