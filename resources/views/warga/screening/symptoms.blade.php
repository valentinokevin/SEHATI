{{-- Rahmadevi: W06; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
<form data-screening-step="consent" data-next="{{ route('warga.screening.plan') }}" data-ews="{{ route('warga.ews.result') }}">
<div data-symptom-step>
<div class="mx-auto w-100" style="max-width: 1020px;">
    {{-- Header Banner Mint --}}
    <div class="rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: #E7F4F1; border: 1px solid #D5EAE5;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-2" style="background-color: #FFFFFF; color: #0D655D; font-weight: 600;">
                &bull; Tahap Skrining Gejala Awal
            </span>
            <h1 class="h3 fw-bold font-serif-sehati mb-1" style="color: #0B4F4A;">Keluhan dan Tanda Bahaya</h1>
            <p class="mb-0 small" style="color: #4A6663;">Silakan pilih keluhan yang Anda rasakan saat ini</p>
        </div>
        <div class="d-none d-sm-block">
            <x-sehati-logo :height="84" />
        </div>
    </div>

    <div class="row g-4 align-items-stretch">
        {{-- Kolom Kiri: Keluhan & Gejala Saat Ini --}}
        <div class="col-lg-7">
            <div class="bg-white rounded-4 p-4 h-100" style="border: 1.5px solid #9ECAC3;">
                <h2 class="h5 fw-bold mb-1" style="color: #0B4F4A;">Keluhan &amp; Gejala Saat Ini</h2>
                <p class="small text-secondary mb-3">Pilih gejala yang dirasakan</p>

                <x-screening-input name="chief_complaint" label="Keluhan utama" />
                <x-screening-input name="duration_text" label="Durasi keluhan" />
                <x-screening-input name="severity" label="Tingkat keluhan"
                    :choices="['MILD'=>'Ringan','MODERATE'=>'Sedang','SEVERE'=>'Berat']" />
                <x-screening-input name="condition_change" label="Perubahan kondisi"
                    :choices="['UNCHANGED'=>'Tidak berubah','IMPROVING'=>'Membaik','WORSENING'=>'Memburuk']" />
                @foreach(['unexplained_complaint'=>'Keluhan belum dapat dijelaskan', 'unaddressed_control'=>'Kebutuhan kontrol belum ditangani',
                    'no_individual_oxygen_target_reported'=>'Tidak ada target oksigen individual yang diresepkan'] as $key => $label)
                    <x-screening-input :name="$key" :label="$label" :choices="['yes'=>'Ya','no'=>'Tidak']" />
                @endforeach
            </div>
        </div>

        {{-- Kolom Kanan: Pertanyaan Tanda Bahaya --}}
        <div class="col-lg-5">
            <div class="rounded-4 p-4 h-100 d-flex flex-column justify-content-between" style="background-color: #FCEEEE; border: 1.5px solid #F3C6C6;">
                <div>
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-white" style="width: 40px; height: 40px; background-color: #A61C1C;">
                            &#9888;
                        </div>
                        <div>
                            <div class="text-uppercase fw-bold" style="font-size: 0.65rem; color: #A61C1C;">Wajib Evaluasi</div>
                            <h2 class="h5 fw-bold mb-1" style="color: #7A1414;">Pertanyaan Tanda Bahaya</h2>
                            <p class="mb-0" style="font-size: 0.72rem; color: #9E2A2A;">
                                Wajib diperiksa! Kondisi di bawah ini memerlukan penanganan darurat segera oleh nakes/kader.
                            </p>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        @foreach(['reported_danger_signs'=>'Tanda bahaya dilaporkan', 'unresponsive'=>'Tidak responsif',
                            'severe_breathing_difficulty'=>'Kesulitan bernapas berat', 'central_cyanosis'=>'Kebiruan sentral',
                            'active_seizure'=>'Kejang aktif', 'heavy_bleeding'=>'Perdarahan banyak',
                            'acute_chest_pain'=>'Nyeri dada akut', 'acute_abdominal_pain'=>'Nyeri perut akut',
                            'persistent_severe_headache'=>'Sakit kepala berat menetap', 'vision_changes'=>'Gangguan penglihatan'] as $key => $label)
                            <div class="p-2 rounded-3 bg-white">
                                <x-screening-input :name="$key" :label="$label" :choices="['yes'=>'Ya','no'=>'Tidak']" />
                            </div>
                        @endforeach
                    </div>
                </div>
                <p class="small mt-3 mb-0">Jika ada tanda bahaya, segera minta bantuan petugas kios.</p>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-1">
        <a href="{{ route('warga.profile.confirm') }}" class="btn sehati-btn-soft px-4 py-2 d-inline-flex align-items-center gap-2">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali</span>
        </a>

        <button type="button" data-show-consent id="simpanKeluhanBtn" class="btn sehati-btn-primary px-4 py-3 rounded-pill d-inline-flex align-items-center gap-2">
            <span id="simpanKeluhanBtnText">Tinjau Persetujuan</span>
            <span aria-hidden="true">&rarr;</span>
        </button>
    </div>
</div>


</div>
<div data-consent-step hidden>
<x-screening-consent-sheet />
</div>
</form>
@endsection
