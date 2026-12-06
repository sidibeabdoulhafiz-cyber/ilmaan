<?php

namespace App\Support;

use App\Models\AppSetting;

/**
 * Referral settings (CDC 4, "Réglages parrainage"), edited in Entités → ILMAAN → Contenus du site → Commun au groupe.
 */
final class ReferralSettings
{
    /** CDC 4: rewards are acquired 7 days after the referee's payment. */
    public const DEFAULT_SAFETY_DAYS = 7;

    public static function enabled(): bool
    {
        return (bool) (self::values()['enabled'] ?? true);
    }

    public static function safetyDays(): int
    {
        return max(0, (int) (self::values()['safety_days'] ?? self::DEFAULT_SAFETY_DAYS));
    }

    /** Rewards a person may earn in one day before the next ones wait for the team; null: no cap. TODO(owner): Q47. */
    public static function dailyCap(): ?int
    {
        return self::positive('daily_cap');
    }

    /** A reward above this amount (FCFA) waits for the team; null: none. TODO(owner): Q47. */
    public static function reviewAbove(): ?int
    {
        return self::positive('review_above');
    }

    private static function positive(string $key): ?int
    {
        $value = self::values()[$key] ?? null;

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /** @return array<string, mixed> */
    private static function values(): array
    {
        return (array) AppSetting::query()->whereNull('entity_id')->where('key', 'referral')->value('value');
    }
}
