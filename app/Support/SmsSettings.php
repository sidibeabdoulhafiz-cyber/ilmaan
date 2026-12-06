<?php

namespace App\Support;

use App\Models\AppSetting;

/** CDC 13: SMS is a secondary option, off by default (Entités → ILMAAN → Contenus du site → SMS). */
final class SmsSettings
{
    public static function enabled(): bool
    {
        return (bool) (self::values()['enabled'] ?? false);
    }

    /** Name shown as sender (11 letters or digits at most, to be checked with each operator). */
    public static function senderName(): ?string
    {
        $name = self::values()['sender_name'] ?? null;

        return is_string($name) && preg_match('/^[A-Za-z0-9]{1,11}$/', $name) === 1 ? $name : null;
    }

    /** @return array<string, mixed> */
    private static function values(): array
    {
        $value = AppSetting::query()->whereNull('entity_id')->where('key', 'sms')->value('value');

        return is_array($value) ? $value : [];
    }
}
