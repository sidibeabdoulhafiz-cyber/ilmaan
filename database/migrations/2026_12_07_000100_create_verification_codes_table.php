<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 13: codes sent by email, 6 digits, stored hashed, with a validity, a number of tries and a send limit (CDC 4: 10 minutes, 5 tries).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete(); // one live code per account
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        // Accounts created before the check keep their access.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);

        if (! DB::table('app_settings')->whereNull('entity_id')->where('key', 'security')->exists()) {
            DB::table('app_settings')->insert([
                'entity_id' => null, 'group' => 'global', 'key' => 'security',
                'value' => json_encode(['code_validity_minutes' => 10, 'code_max_attempts' => 5, 'code_sends_per_hour' => 5]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_codes');
        DB::table('app_settings')->whereNull('entity_id')->where('key', 'security')->delete();
    }
};
