@props(['name', 'label', 'value' => '', 'hint' => null])
@php($old = old($name, $value))
@php($notes = implode(' ', array_filter([$hint ? "{$name}-hint" : null, $errors->has($name) ? "{$name}-error" : null])))
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    {{-- A crafted request can send an array here. It fails validation and must not break the page. --}}
    <input id="{{ $name }}" name="{{ $name }}" value="{{ is_array($old) ? '' : $old }}" autocomplete="off"
        @error($name) aria-invalid="true" @enderror @if ($notes) aria-describedby="{{ $notes }}" @endif {{ $attributes }}>
    @if ($hint)<p class="hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="error" id="{{ $name }}-error">{{ $message }}</p>@enderror
</div>
