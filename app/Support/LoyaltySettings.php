<?php

namespace App\Support;

use App\Models\AppSetting;

/**
 * CDC 11.4 loyalty settings, edited in Entités → ILMAAN → Contenus du site → Fidélité.
 * A mechanism works only when it is switched on and has a value (TODO(owner): Q49).
 */
final class LoyaltySettings
{
    /** Percent of each online payment returned as credit, or null when off. */
    public static function cashbackPercent(): ?int
    {
        return self::enabled('cashback_enabled') ? self::positive('cashback_percent', 100) : null;
    }

    public static function cashbackValidityDays(): ?int
    {
        return self::positive('cashback_validity_days', 3650);
    }

    /** Percent off of the birthday code, or null when off. */
    public static function birthdayPercent(): ?int
    {
        return self::enabled('birthday_enabled') ? self::positive('birthday_percent', 100) : null;
    }

    public static function birthdayValidityDays(): int
    {
        return self::positive('birthday_validity_days', 365) ?? 30;
    }

    private static function enabled(string $key): bool
    {
        return (bool) (self::values()[$key] ?? false);
    }

    private static function positive(string $key, int $max): ?int
    {
        $value = self::values()[$key] ?? null;

        return is_numeric($value) && (int) $value > 0 ? min($max, (int) $value) : null;
    }

    /** @return array<string, mixed> */
    private static function values(): array
    {
        return (array) AppSetting::query()->whereNull('entity_id')->where('key', 'loyalty')->value('value');
    }
}
