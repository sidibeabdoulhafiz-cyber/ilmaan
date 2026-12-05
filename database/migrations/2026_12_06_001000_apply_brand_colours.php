<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * D024: the brand colours (blue, green, orange) given by the owner replace the first demo palettes.
 * A palette already changed in the admin is left as it is.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string|null, 1: string, 2: string}> slug => [old seeded primary, new primary, new accent] */
    private const PALETTES = [
        'ilmaan' => ['#14306b', '#1d5eb8', '#f39200'],
        'creative' => ['#0a4dad', '#f39200', '#3fa535'],
        'academy' => ['#0f5a4a', '#3fa535', '#f39200'],
        'sawa' => ['#6b2d14', '#f39200', '#3fa535'],
        'soft' => [null, '#1d5eb8', '#3fa535'],
    ];

    public function up(): void
    {
        foreach (self::PALETTES as $slug => [$old, $primary, $accent]) {
            $entityId = DB::table('entities')->where('slug', $slug)->value('id');
            if ($entityId === null) {
                continue;
            }
            $row = DB::table('app_settings')->where('entity_id', $entityId)->where('key', 'theme')->first();
            $theme = $row === null ? [] : (array) json_decode((string) $row->value, true);
            if (($theme['primary'] ?? null) !== $old) {
                continue;
            }
            $value = json_encode([...$theme,
                'primary' => $primary,
                'primary-contrast' => $primary === '#1d5eb8' ? '#ffffff' : '#14181f',
                'accent' => $accent,
                'accent-contrast' => '#14181f',
                'accent-text' => $accent === '#f39200' ? '#a35a00' : '#2b7a24',
                'surface-alt' => '#f4f5f7',
            ]);
            if ($row === null) {
                DB::table('app_settings')->insert(['entity_id' => $entityId, 'key' => 'theme', 'group' => 'theme', 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
            } else {
                DB::table('app_settings')->where('id', $row->id)->update(['value' => $value, 'updated_at' => now()]);
            }
        }
        // Every entity's hero shows its own colour, as the group's and Creative's already do.
        foreach (['academy', 'sawa', 'soft'] as $slug) {
            $entityId = DB::table('entities')->where('slug', $slug)->value('id');
            $row = DB::table('app_settings')->where('entity_id', $entityId)->where('key', 'hero')->first();
            $hero = $row === null ? null : (array) json_decode((string) $row->value, true);
            if ($hero !== null && ! array_key_exists('background', $hero)) {
                DB::table('app_settings')->where('id', $row->id)->update(['value' => json_encode([...$hero, 'background' => 'aurora']), 'updated_at' => now()]);
            }
        }
        Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
    }

    public function down(): void
    {
        // Colours are content: nothing to undo.
    }
};
