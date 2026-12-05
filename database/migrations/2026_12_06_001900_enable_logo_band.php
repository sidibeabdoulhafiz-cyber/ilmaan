<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * CDC 6.5: Creative and Academy show the client and partner band once logos are published.
 * Only added where the entity has no band setting yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        $value = json_encode(['enabled' => true, 'position' => 'before_contact', 'split_by_type' => false, 'grayscale' => true]);

        foreach (DB::table('entities')->whereIn('slug', ['creative', 'academy'])->pluck('id') as $entityId) {
            if (DB::table('app_settings')->where('entity_id', $entityId)->where('key', 'logo_band')->exists()) {
                continue;
            }
            DB::table('app_settings')->insert([
                'entity_id' => $entityId, 'group' => 'logo_band', 'key' => 'logo_band', 'value' => $value,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
    }

    public function down(): void
    {
        DB::table('app_settings')->where('key', 'logo_band')->delete();
    }
};
