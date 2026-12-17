@extends('layouts.warga')
@section('title', $screen['title'])
@section('content')
<x-screening-consent-sheet :actionable="false" />
<p class="text-center mt-3"><a class="btn sehati-btn-primary" href="{{ route('warga.screening.symptoms') }}">Isi keluhan dan persetujuan</a></p>
@endsection
