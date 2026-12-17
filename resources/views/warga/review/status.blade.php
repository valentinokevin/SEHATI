@extends('layouts.warga')
@section('title', $screen['title'])
@section('content')
<div class="mx-auto w-100">
    <div class="container py-3">
        <header class="review-page-header rounded-4 bg-light p-4 mb-3">
            <h1 class="h4 fw-bold">Status Peninjauan</h1>
        </header>
        <x-doctor-workflow mode="instructions" />
    </div>
</div>
@endsection
