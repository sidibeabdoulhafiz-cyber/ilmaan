<?php

namespace App\Support;

use App\Contracts\DynamicField;
use App\Enums\FieldType;
use App\Models\Pack;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** Server-side visibility, validation and normalisation of admin-defined fields (CDC 8). */
final class DynamicFields
{
    /**
     * A field is shown when every condition matches an answer already given.
     *
     * @param  array<string, mixed>  $answers
     */
    public static function isVisible(DynamicField $field, array $answers): bool
    {
        foreach ($field->fieldConditions() as $condition) {
            $given = Arr::wrap($answers[$condition['field']] ?? null);
            $given = array_map(fn (mixed $v): string => is_bool($v) ? ($v ? '1' : '0') : (string) (is_scalar($v) ? $v : ''), $given);
            if (array_intersect($given, $condition['values']) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * Rules keyed by field name, only for visible fields.
     *
     * @param  iterable<DynamicField>  $fields
     * @param  array<string, mixed>  $answers
     * @return array<string, array<int, mixed>>
     */
    public static function rules(iterable $fields, array $answers, ?int $entityId, string $prefix = ''): array
    {
        $rules = [];
        foreach ($fields as $field) {
            if (! self::isVisible($field, $answers)) {
                continue;
            }
            $key = $prefix.$field->fieldName();
            $base = $field->fieldRequired() ? ['required'] : ['nullable'];
            $options = $field->fieldOptions();

            $rules[$key] = match ($field->fieldType()) {
                FieldType::Text => [...$base, 'string', 'max:255'],
                FieldType::Textarea => [...$base, 'string', 'max:5000'],
                FieldType::Email => [...$base, 'string', 'email:rfc', 'max:190'],
                FieldType::Phone => [...$base, 'string', 'regex:'.Phone::PATTERN],
                FieldType::Select => [...$base, 'string', Rule::in($options)],
                FieldType::Multiselect, FieldType::Cards => [...$base, 'array', 'max:'.max(1, count($options))],
                FieldType::Checkbox => $field->fieldRequired() ? ['accepted'] : ['nullable', 'boolean'],
                FieldType::File => [...$base, 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf'],
                FieldType::Date => [...$base, 'date'],
                FieldType::Budget => [...$base, 'integer', 'min:0', 'max:1000000000'],
                FieldType::Pack => [...$base, 'integer', Rule::exists(Pack::class, 'id')->where('entity_id', $entityId)->where('is_published', true)],
                FieldType::Url => [...$base, 'url:http,https', 'max:500'],
            };
            if ($field->fieldType()->isMultiple()) {
                $rules[$key.'.*'] = ['string', Rule::in($options)];
            }
        }

        return $rules;
    }

    /** Cleans raw input before validation (phone numbers, empty strings). */
    public static function prepare(DynamicField $field, mixed $value): mixed
    {
        return match ($field->fieldType()) {
            FieldType::Phone => is_string($value) ? Phone::normalize($value) : null,
            FieldType::Checkbox => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            FieldType::Budget => is_string($value) ? (preg_replace('/\D+/', '', $value) ?: null) : $value,
            FieldType::Multiselect, FieldType::Cards => array_values(array_filter(Arr::wrap($value), 'is_string')),
            default => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value,
        };
    }

    /** Human readable value for summaries, emails and exports. */
    public static function display(DynamicField $field, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '—';
        }

        return match ($field->fieldType()) {
            FieldType::Checkbox => $value ? 'Oui' : 'Non',
            FieldType::Budget => Money::fcfa((int) $value),
            FieldType::Pack => (string) (Pack::query()->whereKey($value)->value('name') ?? '—'),
            FieldType::File => 'Fichier joint',
            FieldType::Date => is_string($value) && ($date = date_create($value)) !== false ? $date->format('d/m/Y') : '—',
            default => is_array($value) ? implode(', ', array_map(fn (mixed $v): string => is_scalar($v) ? (string) $v : '', $value)) : (is_scalar($value) ? (string) $value : '—'),
        };
    }

    /** Input attributes for the right mobile keyboard (CDC 4). */
    public static function inputAttributes(FieldType $type): string
    {
        return match ($type) {
            FieldType::Email => 'type=email inputmode=email autocomplete=email',
            FieldType::Phone => 'type=tel inputmode=tel autocomplete=tel placeholder="+225 07 00 00 00 00"',
            FieldType::Budget => 'type=text inputmode=numeric',
            FieldType::Date => 'type=date',
            FieldType::Url => 'type=url inputmode=url',
            default => 'type=text',
        };
    }
}
