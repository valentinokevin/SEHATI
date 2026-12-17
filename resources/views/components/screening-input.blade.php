@props(['name','label','choices' => [], 'type' => 'text'])
<label class="form-label d-block mb-2">
    {{ $label }}
    @if($choices)
        <select class="form-select" name="{{ $name }}">
            <option value="">Belum diketahui</option>
            @foreach($choices as $value => $text)
                <option value="{{ $value }}">{{ $text }}</option>
            @endforeach
        </select>
    @else
        <input class="form-control" name="{{ $name }}" type="{{ $type }}" autocomplete="off">
    @endif
</label>
