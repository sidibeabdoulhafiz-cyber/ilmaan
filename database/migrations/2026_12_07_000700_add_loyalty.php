<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 11.4: loyalty — credit after each payment and a birthday offer, each switched on separately
 * (both off until ILMAAN sets the values, Q49). A promo code can be reserved to one client.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('phone'); // optional, given by the client for the birthday offer
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // reserved to this client
        });

        // Loyalty credit is a grant too (no rule, no referral), so it is spent and expires like referral rewards.
        Schema::table('reward_grants', function (Blueprint $table) {
            $table->foreignId('reward_rule_id')->nullable()->change();
            $table->foreignId('referral_id')->nullable()->change();
            $table->foreignId('invoice_id')->nullable()->unique()->constrained()->nullOnDelete(); // loyalty: the payment it rewards
        });

        if (! DB::table('app_settings')->whereNull('entity_id')->where('key', 'loyalty')->exists()) {
            DB::table('app_settings')->insert([
                'entity_id' => null, 'group' => 'global', 'key' => 'loyalty',
                // TODO(owner): rates and values (Q49). Every mechanism stays off until switched on.
                'value' => json_encode([
                    'cashback_enabled' => false, 'cashback_percent' => null, 'cashback_validity_days' => null,
                    'birthday_enabled' => false, 'birthday_percent' => null, 'birthday_validity_days' => 30,
                ]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
        }
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('reward_grants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('birth_date');
        });
        DB::table('app_settings')->whereNull('entity_id')->where('key', 'loyalty')->delete();
    }
};
