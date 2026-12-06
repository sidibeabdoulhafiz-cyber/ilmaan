<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** CDC 13 (phase 3): SMS as a secondary option, off by default, with its own consent. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('sms_consent')->default(false)->after('email_consent');
        });

        if (! DB::table('app_settings')->whereNull('entity_id')->where('key', 'sms')->exists()) {
            DB::table('app_settings')->insert([
                'entity_id' => null, 'group' => 'global', 'key' => 'sms',
                'value' => json_encode(['enabled' => false, 'sender_name' => null]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sms_consent');
        });
        DB::table('app_settings')->whereNull('entity_id')->where('key', 'sms')->delete();
    }
};
