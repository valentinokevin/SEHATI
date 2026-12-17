@props(['height' => 48, 'class' => ''])

<img src="{{ asset('images/logo-sehati.png') }}"
     alt="SEHATI - Posyandu Digital, Sehat Bersama"
     style="height: {{ $height }}px; width: auto; object-fit: contain;"
     class="{{ $class }}">