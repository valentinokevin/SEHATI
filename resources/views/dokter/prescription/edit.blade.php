@extends('layouts.app')
@section('title', $screen['title'])
@section('content')
@include('dokter.partials.dashboard-styles')
@include('dokter.partials.review-styles')
<div class="doctor-dashboard doctor-review">
@include('dokter.partials.navbar')
    <div class="review-content">
        <header class="review-page-header rounded-4 bg-light p-4 mb-3">
            <h1 class="h4 fw-bold">Resep Digital Dokter</h1>
        </header>
        <x-doctor-workflow mode="prescription" />
    </div>
</div>
@endsection
