{{-- Rahmadevi: W06; pertahankan route dan kontrak. --}}
@extends('layouts.warga')
@section('title', $screen['title'])

@section('content')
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

                {{-- Keluhan Awal --}}
                <div class="p-3 rounded-3 mb-4" style="background-color: #F4FAF9; border: 1px solid #DFECEA;">
                    <div class="text-uppercase fw-bold mb-2" style="font-size: 0.65rem; color: #647C79;">Keluhan Awal (Dari Tahap Sebelumnya)</div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge rounded-pill px-3 py-2 bg-white border" style="color: #0D655D; border-color: #CBE4DF !important; font-size: 0.8rem;">
                            &#10003; Pusing / Sakit Kepala
                        </span>
                        <small class="text-secondary" style="font-size: 0.74rem;">Tercatat pada verifikasi NIK Posyandu</small>
                    </div>
                </div>

                {{-- Pilihan Keluhan Tambahan --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold small mb-2" style="color: #163E3A;">
                        Pilihan Keluhan Tambahan (Dapat memilih lebih dari satu)
                    </label>
                    <div class="d-flex flex-wrap gap-2" id="symptomChipsContainer">
                        @php
                            $keluhanList = ['Demam', 'Batuk / Pilek', 'Mual / Muntah', 'Badan Lemas', 'Nyeri Sendi / Otot', 'Nyeri Perut', 'Nafsu Makan Turun'];
                        @endphp
                        @foreach($keluhanList as $item)
                            <button type="button"
                                    class="btn rounded-pill px-3 py-2 small fw-semibold symptom-chip {{ $item === 'Batuk / Pilek' ? 'active' : '' }}"
                                    style="min-height: auto;">
                                {{ $item }}
                            </button>
                        @endforeach
                        <button type="button" id="toggleOtherSymptomBtn" class="btn rounded-pill px-3 py-2 small fw-semibold" style="min-height: auto; background-color: #E7F4F1; color: #0D655D;">
                            + Keluhan Lainnya
                        </button>
                    </div>
                    <div id="otherSymptomBox" class="mt-2 d-none">
                        <input type="text" class="form-control form-control-sm rounded-3" placeholder="Tuliskan keluhan tambahan lainnya...">
                    </div>
                </div>

                {{-- Durasi Keluhan --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold small mb-2" style="color: #163E3A;">
                        Berapa Lama Keluhan Dirasakan? (Durasi)
                    </label>
                    <div class="row g-2" id="durationGroup">
                        @foreach(['< 1 Hari', '1–3 Hari', '4–7 Hari', '> 1 Minggu'] as $dur)
                            <div class="col-6 col-sm-3">
                                <button type="button"
                                        class="btn w-100 py-2 rounded-3 small fw-semibold duration-btn {{ $dur === '1–3 Hari' ? 'active' : '' }}">
                                    {{ $dur }}
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Tingkat Keparahan --}}
                <div>
                    <label class="form-label fw-semibold small mb-2" style="color: #163E3A;">
                        Tingkat Keparahan
                    </label>
                    <div class="row g-2" id="severityGroup">
                        <div class="col-md-4">
                            <button type="button" class="btn text-start p-3 rounded-3 w-100 h-100 severity-btn">
                                <div class="fw-bold small mb-1">Ringan</div>
                                <div style="font-size: 0.7rem; opacity: 0.85;">Masih bisa beraktivitas biasa tanpa kendala</div>
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn text-start p-3 rounded-3 w-100 h-100 severity-btn active">
                                <div class="fw-bold small mb-1">Sedang</div>
                                <div style="font-size: 0.7rem; opacity: 0.9;">Aktivitas harian mulai terganggu &amp; perlu istirahat</div>
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn text-start p-3 rounded-3 w-100 h-100 severity-btn">
                                <div class="fw-bold small mb-1">Berat</div>
                                <div style="font-size: 0.7rem; opacity: 0.85;">Tidak sanggup beraktivitas mandiri sama sekali</div>
                            </button>
                        </div>
                    </div>
                </div>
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

                    <div class="d-flex flex-column gap-2 mt-3">
                        @php
                            $redFlags = [
                                'Nyeri dada hebat, rasa tertekan, atau menjalar ke lengan/leher',
                                'Sesak napas berat, bibir kebiruan, atau sulit berbicara',
                                'Penurunan kesadaran, pingsan tiba-tiba, atau kejang',
                                'Perdarahan aktif atau demam sangat tinggi disertai menggigil hebat',
                                'Kondisi khusus (Ibu hamil dengan keluhan akut / lansia lemah mendadak)',
                            ];
                        @endphp
                        @foreach($redFlags as $idx => $flag)
                            <label class="p-3 rounded-3 bg-white d-flex align-items-start gap-2 mb-0" style="border: 1px solid #F2D3D3; cursor: pointer;">
                                <input type="checkbox" class="form-check-input mt-1 red-flag-check" style="min-width: 18px; min-height: 18px;">
                                <span class="small" style="color: #2E3A39; line-height: 1.4;">{{ $flag }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div id="redFlagAlertBox" class="alert alert-danger mt-3 mb-0 py-2 px-3 small d-none">
                    <strong>Tanda bahaya terdeteksi (Mode Simulasi):</strong> Sistem akan mengarahkan ke halaman simulasi bantuan darurat &amp; pendampingan kader segera (bukan panggilan 119/ambulans nyata).
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Tombol Navigasi Bawah --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 px-1">
        <a href="{{ route('warga.profile.confirm') }}" class="btn sehati-btn-soft px-4 py-2 d-inline-flex align-items-center gap-2">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali</span>
        </a>

        <a id="simpanKeluhanBtn" href="{{ route('warga.screening.consent') }}" class="btn sehati-btn-primary px-4 py-3 rounded-pill d-inline-flex align-items-center gap-2">
            <span id="simpanKeluhanBtnText">Simpan Keluhan &amp; Lanjutkan</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
</div>

@push('styles')
<style>
    .symptom-chip, .duration-btn, .severity-btn {
        background-color: #E7F4F1;
        color: #163E3A;
        border: 1px solid #D5EAE5;
        transition: all 0.15s ease;
    }
    .symptom-chip.active, .duration-btn.active, .severity-btn.active {
        background-color: #0B4F4A !important;
        color: #FFFFFF !important;
        border-color: #0B4F4A !important;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.symptom-chip').forEach(btn => {
        btn.addEventListener('click', () => btn.classList.toggle('active'));
    });

    document.getElementById('toggleOtherSymptomBtn').addEventListener('click', () => {
        document.getElementById('otherSymptomBox').classList.toggle('d-none');
    });

    document.querySelectorAll('.duration-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.duration-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    document.querySelectorAll('.severity-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.severity-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    const redChecks = document.querySelectorAll('.red-flag-check');
    const redAlert = document.getElementById('redFlagAlertBox');
    const nextBtn = document.getElementById('simpanKeluhanBtn');
    const nextBtnText = document.getElementById('simpanKeluhanBtnText');
    const consentUrl = "{{ route('warga.screening.consent') }}";
    const emergencyUrl = "{{ route('warga.emergency.help') }}";

    function readPreConsentBag() {
        try {
            const raw = window.name || '';
            if (raw.startsWith('SEHATI_PRECONSENT:')) {
                return JSON.parse(raw.slice('SEHATI_PRECONSENT:'.length)) || {};
            }
        } catch (e) {}
        return {};
    }

    function writePreConsentBag(bag) {
        try {
            window.name = 'SEHATI_PRECONSENT:' + JSON.stringify(bag);
        } catch (e) {}
    }

    function syncSymptomsState() {
        const selectedChips = Array.from(document.querySelectorAll('.symptom-chip.active')).map(el => el.textContent.trim());
        const otherVal = document.querySelector('#otherSymptomBox input')?.value.trim();
        if (otherVal) selectedChips.push(otherVal);

        const allComplaints = ['Pusing / Sakit Kepala', ...selectedChips];
        const duration = document.querySelector('.duration-btn.active')?.textContent.trim() || '1–3 Hari';
        const severity = document.querySelector('.severity-btn.active .fw-bold')?.textContent.trim() || 'Sedang';
        const hasDanger = Array.from(redChecks).some(c => c.checked);

        // Tidak menyimpan data keluhan/draft/danger ke sessionStorage sebelum consent diberikan
        const bag = readPreConsentBag();
        bag.complaints = {
            list: allComplaints,
            primary: allComplaints.join(', '),
            duration: duration,
            severity: severity,
            hasDanger: hasDanger
        };
        writePreConsentBag(bag);
    }

    redChecks.forEach(chk => {
        chk.addEventListener('change', () => {
            const hasDanger = Array.from(redChecks).some(c => c.checked);
            if (hasDanger) {
                redAlert.classList.remove('d-none');
                nextBtn.href = emergencyUrl;
                nextBtn.style.backgroundColor = '#A61C1C';
                nextBtnText.textContent = 'Panggil Bantuan Darurat Segera (Simulasi)';
            } else {
                redAlert.classList.add('d-none');
                nextBtn.href = consentUrl;
                nextBtn.style.backgroundColor = '#0B4F4A';
                nextBtnText.textContent = 'Simpan Keluhan & Lanjutkan';
            }
            syncSymptomsState();
        });
    });

    nextBtn.addEventListener('click', () => {
        syncSymptomsState();
    });
});
</script>
@endpush
@endsection
