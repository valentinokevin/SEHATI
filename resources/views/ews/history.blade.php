@extends(auth()->user()->role->value === 'WARGA' ? 'layouts.warga' : 'layouts.app')
@section('title', $screen['title'])
@section('content')
@if($visit)
    <form method="GET" class="mb-3">
        <input type="hidden" name="visit" value="{{ $visit }}">
        <label>Revisi <input type="number" min="1" name="revision" value="{{ is_scalar(request('revision')) ? request('revision') : '' }}"></label>
        <button type="submit" class="btn btn-light">Tampilkan revisi</button>
    </form>
    <x-ews-result-panel :visit="$visit" :revision="is_scalar(request('revision')) ? request('revision') : null" />
@else
    <section class="bg-white border rounded-4 p-4">
        <h1 class="h4">Riwayat penilaian EWS</h1>
        @forelse($visits as $entry)
            <a class="d-block mb-2" href="{{ route($detailRoute, ['visit' => $entry->id]) }}">{{ $entry->completed_at }}</a>
        @empty
            <p class="mb-0">Belum ada penilaian EWS dalam riwayat yang dapat diakses.</p>
        @endforelse
    </section>
@endif
@endsection
