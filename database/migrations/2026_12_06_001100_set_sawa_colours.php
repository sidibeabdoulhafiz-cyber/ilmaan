<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** D024: Sawa becomes orange / green (owner's choice), unless its palette was changed in the admin. */
return new class extends Migration
{
    public function up(): void
    {
        $entityId = DB::table('entities')->where('slug', 'sawa')->value('id');
        $row = DB::table('app_settings')->where('entity_id', $entityId)->where('key', 'theme')->first();
        if ($row === null) {
            return;
        }
        $theme = (array) json_decode((string) $row->value, true);
        if (($theme['primary'] ?? null) !== '#3fa535' || ($theme['accent'] ?? null) !== '#3fa535') {
            return;
        }
        DB::table('app_settings')->where('id', $row->id)->update(['value' => json_encode([...$theme, 'primary' => '#f39200']), 'updated_at' => now()]);
        Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
    }

    public function down(): void
    {
        // Colours are content: nothing to undo.
    }
};
