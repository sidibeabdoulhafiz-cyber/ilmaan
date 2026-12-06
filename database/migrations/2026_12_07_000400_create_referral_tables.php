<?php

use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * CDC 11.2 and 17: referral codes and links, referred accounts, reward rules, rewards granted
 * after the referee's first complete payment and a safety delay, and the immutable credit ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete(); // one code and link per account
            $table->string('code', 20)->unique();
            $table->unsignedInteger('clicks')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referee_id')->unique()->constrained('users')->cascadeOnDelete(); // referred once, at sign-up
            $table->string('status', 20)->default('registered'); // registered, qualified, rewarded, rejected
            $table->string('signup_ip', 45)->nullable(); // fraud check only
            $table->foreignId('qualifying_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamp('qualified_at')->nullable();
            $table->string('note', 190)->nullable(); // why it was refused or held, for the team
            $table->timestamps();
            $table->index(['referrer_id', 'status']);
        });

        Schema::create('reward_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->nullable()->constrained()->cascadeOnDelete(); // null: a payment to any entity
            $table->string('name', 120);
            $table->string('beneficiary', 20); // referrer, referee
            $table->string('kind', 20); // credit (fixed), commission (% of the qualifying payment)
            $table->unsignedInteger('amount')->nullable(); // FCFA, for a fixed credit
            $table->unsignedTinyInteger('percent')->nullable(); // for a commission
            $table->unsignedInteger('max_amount')->nullable(); // ceiling of one reward
            $table->unsignedInteger('min_invoice_amount')->nullable();
            $table->unsignedSmallInteger('nth_referral')->nullable(); // tier: only at the referrer's Nth paying referral
            $table->unsignedSmallInteger('validity_days')->nullable(); // credit expiry; null: never
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('reward_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reward_rule_id')->constrained()->restrictOnDelete();
            $table->foreignId('referral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->unsignedInteger('remaining')->default(0); // credit of this grant not yet spent
            $table->string('status', 20)->default('pending'); // pending, acquired, used, expired, cancelled
            $table->boolean('needs_review')->default(false);
            $table->string('review_reason', 190)->nullable();
            $table->timestamp('available_at'); // end of the safety delay
            $table->timestamp('acquired_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['reward_rule_id', 'referral_id']);
            $table->index(['status', 'available_at']);
        });

        Schema::create('credit_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount'); // FCFA, + earned, - spent or expired
            $table->unsignedInteger('balance_after');
            $table->string('reason', 30);
            $table->foreignId('reward_grant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 190)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent(); // append-only: no updated_at
            $table->index(['user_id', 'id']);
        });

        if (! DB::table('app_settings')->whereNull('entity_id')->where('key', 'referral')->exists()) {
            DB::table('app_settings')->insert([
                'entity_id' => null, 'group' => 'global', 'key' => 'referral',
                // CDC 4: safety delay of 7 days. TODO(owner): daily cap and review threshold (Q47).
                'value' => json_encode(['enabled' => true, 'safety_days' => 7, 'daily_cap' => null, 'review_above' => null]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::for(['referrals'], Permissions::ACTIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        Role::query()->where('name', Role::ADMIN)->first()?->givePermissionTo(Permissions::for(['referrals'], Permissions::ACTIONS));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_ledger');
        Schema::dropIfExists('reward_grants');
        Schema::dropIfExists('reward_rules');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('referral_codes');
        DB::table('app_settings')->whereNull('entity_id')->where('key', 'referral')->delete();
        Permission::query()->where('name', 'like', 'referrals.%')->delete();
    }
};
