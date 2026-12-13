
{{-- REQ-D03: Antrean Kasus Dokter --}}
{{-- FE-B: Isyana --}}

@extends('layouts.app')

@section('title', $screen['title'])

@section('content')

@include('dokter.partials.dashboard-styles')
@include('dokter.partials.queue-styles')

<div class="doctor-dashboard doctor-queue">

    @include('dokter.partials.navbar')

    <main class="queue-content">

        <h1 class="visually-hidden">Antrean Kasus Dokter</h1>

        <div class="queue-integration-note" role="status">
            Data antrean belum terintegrasi dengan backend.
            Kartu berikut merupakan kerangka tampilan.
        </div>

        <div class="queue-grid">

            {{-- ANTREAN TRIASE MERAH --}}
            <section class="queue-column queue-red"
                     aria-labelledby="queue-red-title">

                <header class="queue-section-header">

                    <h2 id="queue-red-title">
                        <span aria-hidden="true">✱</span>
                        ANTREAN TRIASE MERAH
                    </h2>

                    <span class="queue-count">
                        — Antrean
                    </span>

                </header>

                {{-- Kerangka kartu, bukan data pasien --}}
                <article class="queue-patient-card">

                    <div class="queue-patient-header">

                        <div class="queue-avatar">
                            —
                        </div>

                        <div class="queue-patient-identity">
                            <h3>Nama Pasien</h3>
                            <p>Lokasi kios belum tersedia</p>
                        </div>

                        <span class="queue-time">
                            — mnt lalu
                        </span>

                    </div>

                    <div class="queue-tags">
                        <span class="queue-tag">
                            Kader Pendamping: —
                        </span>
                    </div>

                    <div class="queue-vitals">

                        <div class="queue-vital">
                            <span>TEKANAN DARAH</span>
                            <strong>—</strong>
                            <small>mmHg</small>
                        </div>

                        <div class="queue-vital">
                            <span>SPO2</span>
                            <strong>—</strong>
                            <small>%</small>
                        </div>

                        <div class="queue-vital">
                            <span>NADI</span>
                            <strong>—</strong>
                            <small>bpm</small>
                        </div>

                    </div>

                    <div class="queue-anamnesis">

                        <h4 class="queue-red-text">
                            Keluhan Utama Anamnesis:
                        </h4>

                        <p>
                            Data keluhan belum tersedia.
                        </p>

                    </div>

                    @if(app()->environment('local'))
                        <a href="{{ route('dokter.queue.show', ['preview' => 'D05']) }}"
                        class="queue-detail-btn queue-btn-red">
                            Buka Detail Triase Merah
                            <span aria-hidden="true">→</span>
                        </a>
                    @else
                        <button type="button"
                                class="queue-detail-btn queue-btn-red"
                                disabled>
                            Buka Detail Triase Merah
                        </button>
                    @endif
                </article>

                

            </section>

            {{-- ANTREAN TRIASE KUNING --}}
            <section class="queue-column queue-yellow"
                     aria-labelledby="queue-yellow-title">

                <header class="queue-section-header">

                    <h2 id="queue-yellow-title">
                        <span aria-hidden="true">✚</span>
                        ANTREAN TRIASE KUNING
                    </h2>

                    <span class="queue-count">
                        — Antrean
                    </span>

                </header>

                {{-- Kerangka kartu, bukan data pasien --}}
                <article class="queue-patient-card">

                    <div class="queue-patient-header">

                        <div class="queue-avatar">
                            —
                        </div>

                        <div class="queue-patient-identity">
                            <h3>Nama Pasien</h3>
                            <p>Lokasi kios belum tersedia</p>
                        </div>

                        <span class="queue-time">
                            — mnt lalu
                        </span>

                    </div>

                    <div class="queue-tags">

                        <span class="queue-tag queue-tag-yellow">
                            Status Pasien: —
                        </span>

                        <span class="queue-tag">
                            Kader Pendamping: —
                        </span>

                    </div>

                    <div class="queue-vitals">

                        <div class="queue-vital">
                            <span>TEKANAN DARAH</span>
                            <strong>—</strong>
                            <small>mmHg</small>
                        </div>

                        <div class="queue-vital">
                            <span>SPO2</span>
                            <strong>—</strong>
                            <small>%</small>
                        </div>

                        <div class="queue-vital">
                            <span>NADI</span>
                            <strong>—</strong>
                            <small>bpm</small>
                        </div>

                    </div>

                    <div class="queue-anamnesis">

                        <h4>Ringkasan Anamnesis Kader:</h4>

                        <p>
                            Data anamnesis belum tersedia.
                        </p>

                    </div>

                    @if(app()->environment('local'))
                        <a href="{{ route('dokter.queue.show', ['preview' => 'D04']) }}"
                        class="queue-detail-btn queue-btn-yellow">
                            Buka Detail Triase Kuning
                            <span aria-hidden="true">→</span>
                        </a>
                    @else
                        <button type="button"
                                class="queue-detail-btn queue-btn-yellow"
                                disabled>
                            Buka Detail Triase Kuning
                        </button>
                    @endif

                </article>

            </section>

        </div>
        <div class="doctor-bottom-section queue-bottom-section-only">
            <div class="doctor-bottom-brand">
                <img src="{{ asset('images/dokter/logo-sehati.png') }}"
                    alt="Logo SEHATI"
                    class="doctor-footer-logo">
            </div>
        </div>

    </main>

</div>

@endsection
