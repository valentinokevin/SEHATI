@extends($doctor ? 'layouts.app' : 'layouts.warga')
@section('title', $screen['title'])
@section('content')
@php
    $date = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Jakarta')->format('d M Y H:i:s') . ' WIB' : '—';
    $index = $doctor ? 'dokter.history.index' : 'warga.history.index';
@endphp
<div class="mx-auto d-grid gap-3" style="max-width: 960px; color: #0B4F4A;">
@if(!$visit)
    <section class="bg-white border rounded-4 p-4">
        <h1 class="h4 font-serif-sehati">{{ $doctor ? 'Riwayat Pasien' : 'Akun dan Riwayat Kesehatan' }}</h1>
        @unless($doctor)
            <a href="{{ route('warga.profile.edit') }}" class="btn btn-light mb-3">Profil kesehatan</a>
        @endunless
        @forelse($visits as $entry)
            <a class="d-flex justify-content-between gap-3 border-top py-3 text-reset" href="{{ route($detailRoute, ['visit' => $entry->id]) }}">
                <span>{{ $doctor ? $entry->patientProfile?->name : $entry->kiosk?->name }}</span>
                <span>{{ $date($entry->started_at ?? $entry->created_at) }} · {{ $entry->status->value }}</span>
            </a>
        @empty
            <p class="mb-0">Belum ada kunjungan yang dapat diakses.</p>
        @endforelse
        {{ $visits->links() }}
    </section>
@else
    <section class="bg-white border rounded-4 p-4">
        <a href="{{ route($index) }}" class="btn btn-light mb-3">Kembali ke riwayat</a>
        <h1 class="h4 font-serif-sehati">{{ $doctor ? 'Resume Kunjungan' : 'Detail Kunjungan' }}</h1>
        <p>{{ $visit->patientProfile?->name }} · {{ $visit->kiosk?->name }} · {{ $date($visit->started_at ?? $visit->created_at) }} · {{ $visit->status->value }}</p>
        @if($doctor && in_array($visit->status->value, ['PENDING','IN_PROGRESS'], true))
            <a href="{{ route('dokter.queue.show', ['visit' => $visit->id]) }}" class="btn btn-light">Lanjutkan tinjauan dokter</a>
        @endif
    </section>
    <section class="bg-white border rounded-4 p-4">
        <h2 class="h5">Pengukuran tersimpan</h2>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Parameter</th><th>Nilai</th><th>Kualitas</th><th>Sumber dan metode</th><th>Waktu asli</th><th>Revisi</th></tr></thead>
            <tbody>
            @forelse($data['measurements'] as $row)
                <tr><td>{{ $row->parameter }}</td><td>{{ $row->value ?? '—' }} {{ $row->unit }}</td><td>{{ $row->quality }}</td>
                    <td>{{ $row->source }} · {{ $row->method }}</td><td>{{ $date($row->measured_at) }}</td>
                    <td>{{ isset($data['effective'][$row->id]) ? 'Efektif' : 'Historis' }}
                        <details><summary>Jejak pengukuran</summary>{{ $row->id }} @if($row->prior_event_id)<br>Sebelumnya {{ $row->prior_event_id }}@endif</details></td></tr>
            @empty
                <tr><td colspan="6">Belum ada pengukuran.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        {{ $data['measurements']->withQueryString()->links() }}
    </section>
    <section class="bg-white border rounded-4 p-4">
        <h2 class="h5">Riwayat penilaian EWS</h2>
        <p class="small">Penilaian simulasi yang tersimpan. Validasi klinis belum dilakukan.</p>
        @forelse($data['assessments'] as $row)
            <article class="border-top py-3">
                <strong>Revisi {{ $row->revision }} · {{ $row->level ?? $row->evaluation_status }} · {{ $row->completeness }}</strong>
                <p>{{ $row->rule_version }} · {{ $date($row->assessed_at) }}</p>
                @foreach($data['findings']->get($row->id, []) as $finding)
                    <p class="mb-1">{{ $finding->level }} · {{ $finding->rule_code }} · {{ $finding->message }}</p>
                @endforeach
                @foreach(json_decode($row->missing_data, true) ?? [] as $missing)
                    <p class="mb-1">{{ is_string($missing) ? $missing : json_encode($missing) }}</p>
                @endforeach
            </article>
        @empty
            <p>Belum ada penilaian.</p>
        @endforelse
        {{ $data['assessments']->withQueryString()->links() }}
    </section>
    <section class="bg-white border rounded-4 p-4">
        <h2 class="h5">Tinjauan dan tindak lanjut dokter</h2>
        @forelse($data['reviews'] as $row)
            <article class="border-top py-3"><strong>Revisi {{ $row->revision }} · {{ $date($row->completed_at) }}</strong>
                <p class="mb-1">{{ $row->instructions }}</p><p class="mb-1">{{ $row->follow_up }}</p><p class="small mb-1">{{ $row->revision_reason }}</p></article>
        @empty
            <p>Belum ada tinjauan final.</p>
        @endforelse
        {{ $data['reviews']->withQueryString()->links() }}
        <h2 class="h5 mt-3">Resep simulasi</h2>
        @forelse($data['prescriptions'] as $row)
            <article class="border-top py-3"><strong>Versi {{ $row->version }} · {{ $row->status }}</strong>
                @if($row->issued_at)<p class="mb-1">Diterbitkan {{ $date($row->issued_at) }}</p>@endif
                @if($row->cancelled_at)<p class="mb-1">Dibatalkan {{ $date($row->cancelled_at) }} · {{ $row->cancellation_reason }}</p>@endif
                @if($row->status === 'ISSUED')
                    <p class="mb-1">{{ $row->instructions }}</p>
                    @foreach($data['items']->get($row->id, []) as $item)
                        <p class="mb-1">{{ $item->medication_name }} · {{ $item->dosage_text }} · {{ $item->frequency_text }} · {{ $item->duration_text }} · {{ $item->quantity_text }} {{ $item->instructions }}</p>
                    @endforeach
                @endif
                <details><summary>Jejak resep</summary>{{ $row->id }}<br>Tinjauan {{ $row->doctor_review_id }}
                    @if($row->prior_prescription_id)<br>Resep sebelumnya {{ $row->prior_prescription_id }}@endif</details>
            </article>
        @empty
            <p>Belum ada resep diterbitkan atau dibatalkan.</p>
        @endforelse
        {{ $data['prescriptions']->withQueryString()->links() }}
    </section>
    <section class="bg-white border rounded-4 p-4">
        <h2 class="h5">Konsultasi</h2>
        @forelse($data['consultations'] as $row)
            <article class="border-top py-2"><strong>{{ $date($row->start_at) }} · {{ $row->status->value }}</strong>
                @foreach($data['records']->get($row->id, []) as $record)
                    <p class="mb-1">Revisi {{ $record->revision }} · {{ $date($record->recorded_at) }} · {{ $record->notes }} {{ $record->follow_up }}</p>
                @endforeach
            </article>
        @empty <p>Belum ada konsultasi.</p> @endforelse
        {{ $data['consultations']->withQueryString()->links() }}
        <h2 class="h5 mt-3">Bantuan</h2>
        @forelse($data['assistance'] as $row)
            <p>{{ $row->status }} · {{ $date($row->requested_at) }} · {{ $row->reason }}</p>
        @empty <p>Belum ada permintaan bantuan.</p> @endforelse
        {{ $data['assistance']->withQueryString()->links() }}
        <h2 class="h5 mt-3">Rujukan</h2>
        @forelse($data['referrals'] as $row)
            <p>{{ $row->facility_name }} · {{ $row->status }} · {{ $date($row->referred_at) }} · {{ $row->reason }} {{ $row->instructions }} {{ $row->resolution_note }}</p>
        @empty <p>Belum ada rujukan.</p> @endforelse
        {{ $data['referrals']->withQueryString()->links() }}
    </section>
    <section class="bg-white border rounded-4 p-4">
        <h2 class="h5">SEHATI dan mock RME</h2>
        @unless($doctor)
            <a href="{{ route('warga.sync.status', ['visit' => $visit->id]) }}" class="btn btn-light mb-2">Status pengiriman</a>
        @endunless
        @forelse($data['sync'] as $event)
            <article class="border-top py-3">
                <p class="mb-1">SEHATI {{ $event->sync_status }} · Mock RME {{ $event->rme_status }}</p>
                <p class="small mb-1">Waktu asli {{ $date($event->original_at) }} · Diterima SEHATI {{ $date($event->received_at) }}</p>
                @if($event->rme_reference)<p class="small mb-1">{{ $event->rme_reference }} · {{ $date($event->rme_accepted_at) }}</p>@endif
                @if($event->rme_error_code)<p class="small mb-1">{{ $event->rme_error_code }}</p>@endif
                @if($doctor && $event->sync_status === 'SYNCED' && in_array($event->rme_status, ['NOT_SENT','FAILED'], true) && $event->rme_attempt_count < 2)
                    <form method="POST" action="{{ route('api.v1.visits.sync.mock', $visit->id) }}">
                        @csrf
                        <input type="hidden" name="event" value="{{ $event->id }}">
                        <input type="hidden" name="attempt" value="{{ $event->rme_attempt_count }}">
                        <button class="btn btn-light" type="submit">{{ $event->rme_status === 'FAILED' ? 'Coba ulang mock RME' : 'Kirim ke mock RME' }}</button>
                    </form>
                @endif
            </article>
        @empty <p>Belum ada konfirmasi sinkronisasi.</p> @endforelse
        {{ $data['sync']->withQueryString()->links() }}
    </section>
@endif
</div>
@endsection
