@props(['name', 'label', 'value' => ''])
@php($old = old($name, $value))
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    {{-- A crafted request can send an array here. It fails validation and must not break the page. --}}
    <input id="{{ $name }}" name="{{ $name }}" value="{{ is_array($old) ? '' : $old }}" autocomplete="off"
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes }}>
    @error($name)<p class="error" id="{{ $name }}-error">{{ $message }}</p>@enderror
</div>
