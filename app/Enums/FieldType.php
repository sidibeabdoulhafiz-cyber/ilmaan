<?php

namespace App\Enums;

/** Field types shared by configurable forms and brief questions (CDC 8.1, 8.2). */
enum FieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Email = 'email';
    case Phone = 'phone';
    case Select = 'select';
    case Multiselect = 'multiselect';
    case Cards = 'cards';
    case Checkbox = 'checkbox';
    case File = 'file';
    case Date = 'date';
    case Budget = 'budget';
    case Pack = 'pack';
    case Url = 'url';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Texte court',
            self::Textarea => 'Texte long',
            self::Email => 'Email',
            self::Phone => 'Téléphone (+225)',
            self::Select => 'Choix unique',
            self::Multiselect => 'Choix multiple',
            self::Cards => 'Cartes à toucher (choix multiple)',
            self::Checkbox => 'Case à cocher',
            self::File => 'Fichier',
            self::Date => 'Date',
            self::Budget => 'Budget (FCFA)',
            self::Pack => 'Pack',
            self::Url => 'Lien',
        };
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::Select, self::Multiselect, self::Cards], true);
    }

    public function isMultiple(): bool
    {
        return in_array($this, [self::Multiselect, self::Cards], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t): array => [$t->value => $t->label()])->all();
    }
}
