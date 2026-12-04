<?php

namespace App\Models\Concerns;

use App\Enums\FieldType;

/**
 * Shared implementation of DynamicField for models with type, name, label, is_required, options and conditions columns.
 *
 * @property FieldType $type
 * @property string $name
 * @property string $label
 * @property bool $is_required
 * @property string|null $help
 * @property array<int, string>|null $options
 * @property array<int, array{field?: string, values?: array<int, string>}>|null $conditions
 */
trait ActsAsDynamicField
{
    public function fieldType(): FieldType
    {
        return $this->type;
    }

    public function fieldName(): string
    {
        return $this->name;
    }

    public function fieldLabel(): string
    {
        return $this->label;
    }

    public function fieldRequired(): bool
    {
        return $this->is_required;
    }

    public function fieldHelp(): ?string
    {
        return $this->help;
    }

    public function fieldOptions(): array
    {
        return array_values(array_filter($this->options ?? [], 'is_string'));
    }

    public function fieldConditions(): array
    {
        $conditions = [];
        foreach ($this->conditions ?? [] as $condition) {
            if (! empty($condition['field']) && ! empty($condition['values'])) {
                $conditions[] = ['field' => (string) $condition['field'], 'values' => array_map('strval', (array) $condition['values'])];
            }
        }

        return $conditions;
    }
}
