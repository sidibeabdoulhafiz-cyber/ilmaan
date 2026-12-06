<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Carbon;

/**
 * CDC 4 and 13.1 sending rules, edited in Entités → ILMAAN → Contenus du site → Emailing.
 */
final class EmailingSettings
{
    /** CDC 4: daily quota of the sending plan. */
    public static function dailyLimit(): int
    {
        return self::int('daily_limit', 300, 1);
    }

    /** Part of the quota kept for transactional emails (codes, receipts), which always go first. Proposal: Q50. */
    public static function transactionalReserve(): int
    {
        return self::int('transactional_reserve', 50, 0);
    }

    /** Campaign emails a contact receives in 7 days at most. Proposal: Q50. */
    public static function weeklyCap(): int
    {
        return self::int('weekly_cap', 2, 1);
    }

    /** No campaign email between these hours (start included, end excluded). Proposal: 21 h to 8 h (Q50). */
    public static function isQuietHour(Carbon $at): bool
    {
        $start = self::int('quiet_start', 21, 0) % 24;
        $end = self::int('quiet_end', 8, 0) % 24;
        $hour = (int) $at->format('G');

        return $start === $end ? false : ($start < $end ? $hour >= $start && $hour < $end : $hour >= $start || $hour < $end);
    }

    private static function int(string $key, int $default, int $min): int
    {
        $value = ((array) AppSetting::query()->whereNull('entity_id')->where('key', 'emailing')->value('value'))[$key] ?? null;

        return is_numeric($value) ? max($min, (int) $value) : $default;
    }
}
