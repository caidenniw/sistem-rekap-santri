@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'remember' => true, 'errorKey' => null])
@php($fieldError = $errorKey ?? $name)
@php($displayValue = $remember ? old($name, $value) : $value)
@php($displayValue = is_scalar($displayValue) ? $displayValue : '')
<div class="field">
    <label for="{{ $name }}">{{ $label }}@if($attributes->has('required')) <span aria-hidden="true">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" @error($fieldError) aria-invalid="true" @enderror @if($hint || $errors->has($fieldError)) aria-describedby="{{ $name }}-help" @endif {{ $attributes }}>{{ $displayValue }}</textarea>
    @elseif($type === 'select')
        <select id="{{ $name }}" name="{{ $name }}" @error($fieldError) aria-invalid="true" @enderror @if($hint || $errors->has($fieldError)) aria-describedby="{{ $name }}-help" @endif {{ $attributes }}>{{ $slot }}</select>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ $displayValue }}" @endif @error($fieldError) aria-invalid="true" @enderror @if($hint || $errors->has($fieldError)) aria-describedby="{{ $name }}-help" @endif {{ $attributes }}>
    @endif
    @if($hint || $errors->has($fieldError))
        <div class="field-help" id="{{ $name }}-help">@if($hint)<span>{{ $hint }}</span>@endif @error($fieldError)<span class="field-error">{{ $message }}</span>@enderror</div>
    @endif
</div>
