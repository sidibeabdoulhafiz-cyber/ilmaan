<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Creative's WhatsApp number, confirmed by the owner on 06/12/2026 (Q19).
 * Only filled when still empty: a number already typed in the admin is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $entityId = DB::table('entities')->where('slug', 'creative')->value('id');
        $row = $entityId === null ? null : DB::table('app_settings')->where('entity_id', $entityId)->where('key', 'contacts')->first();
        if ($row === null) {
            return;
        }
        $contacts = (array) json_decode((string) $row->value, true);
        if (filled($contacts['whatsapp'] ?? null)) {
            return;
        }
        DB::table('app_settings')->where('id', $row->id)->update([
            'value' => json_encode([...$contacts, 'whatsapp' => '+225 07 16 64 05 78']),
            'updated_at' => now(),
        ]);
        Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
    }

    public function down(): void
    {
        // Contacts are content: nothing to undo.
    }
};
