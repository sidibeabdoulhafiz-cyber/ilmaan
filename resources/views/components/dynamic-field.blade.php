@props(['field', 'value' => null, 'packs' => [], 'prefix' => 'fields'])
@php
    use App\Enums\FieldType;
    $type = $field->fieldType();
    $name = $prefix.'['.$field->fieldName().']';
    $id = 'f-'.$field->fieldName();
    $errorKey = $field->fieldName();
    $error = $errors->first($errorKey) ?: $errors->first($errorKey.'.*');
    $old = old($prefix.'.'.$field->fieldName(), $value);
    $describedBy = trim(($field->fieldHelp() ? $id.'-help ' : '').($error ? $id.'-error' : ''));
@endphp
<div class="grid gap-2" data-field="{{ $field->fieldName() }}" @if ($field->fieldConditions()) data-conditions='@json($field->fieldConditions())' @endif>
    @if ($type->isMultiple())
        <fieldset class="grid gap-2" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
            <legend class="font-semibold">{{ $field->fieldLabel() }}@if ($field->fieldRequired()) <span aria-hidden="true" class="text-accent-text">*</span>@endif</legend>
            <div class="{{ $type === FieldType::Cards ? 'grid grid-cols-2 gap-2 sm:grid-cols-3' : 'grid gap-2' }}">
                @foreach ($field->fieldOptions() as $option)
                    <label class="{{ $type === FieldType::Cards ? 'choice-card' : 'tap gap-3' }}">
                        <input type="checkbox" name="{{ $name }}[]" value="{{ $option }}" class="size-5" @checked(in_array($option, (array) $old, true))>
                        <span>{{ $option }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @elseif ($type === FieldType::Checkbox)
        <label class="tap gap-3"><input type="checkbox" name="{{ $name }}" value="1" class="size-5" @checked($old) @if ($field->fieldRequired()) required @endif> {{ $field->fieldLabel() }}</label>
    @else
        <label for="{{ $id }}" class="font-semibold">{{ $field->fieldLabel() }}@if ($field->fieldRequired()) <span aria-hidden="true" class="text-accent-text">*</span>@endif</label>
        @if ($type === FieldType::Textarea)
            <textarea id="{{ $id }}" name="{{ $name }}" rows="5" class="field py-3" maxlength="5000" @if ($field->fieldRequired()) required @endif @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>{{ $old }}</textarea>
        @elseif ($type === FieldType::Select || $type === FieldType::Pack)
            <select id="{{ $id }}" name="{{ $name }}" class="field" @if ($field->fieldRequired()) required @endif @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                <option value="">Choisir…</option>
                @foreach ($type === FieldType::Pack ? $packs : array_combine($field->fieldOptions(), $field->fieldOptions()) as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) $old === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        @elseif ($type === FieldType::File)
            <input id="{{ $id }}" name="{{ $name }}" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="field py-2" @if ($field->fieldRequired()) required @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        @else
            <input id="{{ $id }}" name="{{ $name }}" {!! \App\Support\DynamicFields::inputAttributes($type) !!} value="{{ is_scalar($old) ? $old : '' }}" class="field" @if ($field->fieldRequired()) required @endif @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        @endif
    @endif
    @if ($field->fieldHelp())<p id="{{ $id }}-help" class="text-sm text-muted">{{ $field->fieldHelp() }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="field-error">{{ $error }}</p>@endif
</div>
