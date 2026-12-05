<?php

namespace App\Enums;

/** CDC 10: mosaic gallery, before and after, mock-ups. */
enum AlbumLayout: string
{
    case Mosaic = 'mosaic';
    case BeforeAfter = 'before_after';
    case Mockups = 'mockups';

    public function label(): string
    {
        return match ($this) {
            self::Mosaic => 'Galerie en mosaïque',
            self::BeforeAfter => 'Avant et après (2 images)',
            self::Mockups => 'Maquettes (grand format)',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
