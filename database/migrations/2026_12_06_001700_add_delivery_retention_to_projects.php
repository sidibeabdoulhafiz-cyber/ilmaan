<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Q36: final files stored on the server are deleted after a delay set in the admin, with a reminder to the client first.
 * Proposed starting values (06/12/2026): kept 90 days, reminder 7 days before. Values already set in the admin are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->timestamp('delivery_reminded_at')->nullable()->after('delivered_at');
        });

        $row = DB::table('app_settings')->whereNull('entity_id')->where('key', 'projects')->first();
        if ($row !== null) {
            $projects = (array) json_decode((string) $row->value, true);
            $projects += ['delivery_retention_days' => 90, 'delivery_reminder_days' => 7];
            DB::table('app_settings')->where('id', $row->id)->update(['value' => json_encode($projects), 'updated_at' => now()]);
            Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
        }
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('delivery_reminded_at');
        });
    }
};
