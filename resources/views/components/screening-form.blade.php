@props(['step','title','next' => '', 'ews' => ''])
<form data-screening-step="{{ $step }}" data-next="{{ $next }}" data-ews="{{ $ews }}"
    class="bg-white border rounded-4 p-4 mx-auto mb-3" style="max-width: 860px;">
    <h1 class="h4 fw-bold font-serif-sehati">{{ $title }}</h1>
    {{ $slot }}
    <p class="small mt-2 mb-0" role="status" aria-live="polite"></p>
</form>
