<?php

namespace App\Enums;

/** CDC 11.1: what a promo code gives. */
enum CouponType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
    case FreeService = 'free_service';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Pourcentage',
            self::Fixed => 'Montant fixe',
            self::FreeService => 'Prestation offerte',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
