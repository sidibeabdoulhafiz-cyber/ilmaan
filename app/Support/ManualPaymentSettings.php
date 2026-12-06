<?php

namespace App\Support;

use App\Enums\MobileMoneyOperator;
use App\Models\AppSetting;

/** CDC 12, plan B: the numbers to pay to and the instructions, set in Entités → ILMAAN → Contenus du site. */
final class ManualPaymentSettings
{
    /** On only when switched on and at least one number is given. */
    public static function enabled(): bool
    {
        return (bool) (self::values()['enabled'] ?? false) && self::accounts() !== [];
    }

    /** @return array<int, array{operator: MobileMoneyOperator, number: string, holder: string|null}> */
    public static function accounts(): array
    {
        $accounts = [];
        foreach ((array) (self::values()['accounts'] ?? []) as $row) {
            $operator = MobileMoneyOperator::tryFrom((string) ($row['operator'] ?? ''));
            $number = trim((string) ($row['number'] ?? ''));
            if ($operator !== null && $number !== '') {
                $accounts[] = ['operator' => $operator, 'number' => $number, 'holder' => filled($row['holder'] ?? null) ? (string) $row['holder'] : null];
            }
        }

        return $accounts;
    }

    public static function instructions(): ?string
    {
        $text = self::values()['instructions'] ?? null;

        return is_string($text) && trim($text) !== '' ? trim($text) : null;
    }

    /** @return array<string, mixed> */
    private static function values(): array
    {
        $value = AppSetting::query()->whereNull('entity_id')->where('key', 'manual_payment')->value('value');

        return is_array($value) ? $value : [];
    }
}
