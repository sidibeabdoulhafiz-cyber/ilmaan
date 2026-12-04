<?php

namespace App\Contracts;

use App\Enums\FieldType;

/** A field defined in the admin (form field or brief question). */
interface DynamicField
{
    public function fieldType(): FieldType;

    public function fieldName(): string;

    public function fieldLabel(): string;

    public function fieldRequired(): bool;

    public function fieldHelp(): ?string;

    /** @return array<int, string> */
    public function fieldOptions(): array;

    /** @return array<int, array{field: string, values: array<int, string>}> */
    public function fieldConditions(): array;
}
