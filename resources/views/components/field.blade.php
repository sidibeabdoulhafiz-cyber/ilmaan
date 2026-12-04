@props(['name', 'label', 'type' => 'text', 'autocomplete' => null, 'inputmode' => null, 'hint' => null])
<div class="grid gap-1">
    <label for="{{ $name }}" class="font-semibold">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if (in_array($type, ['email', 'password'], true) || $name === 'login') spellcheck="false" autocapitalize="none" @endif
        @if ($type !== 'password') value="{{ old($name) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->merge(['class' => 'field']) }}>
    @if ($hint)
        <p class="text-sm text-muted">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
