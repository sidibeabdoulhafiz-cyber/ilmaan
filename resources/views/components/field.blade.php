@props(['name', 'label', 'type' => 'text', 'autocomplete' => null, 'inputmode' => null, 'hint' => null, 'value' => null])
<div class="grid gap-1.5">
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if (in_array($type, ['email', 'password'], true) || $name === 'login') spellcheck="false" autocapitalize="none" @endif
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->merge(['class' => 'field']) }}>
    @if ($hint)
        <p class="field-help">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>
    @enderror
</div>
