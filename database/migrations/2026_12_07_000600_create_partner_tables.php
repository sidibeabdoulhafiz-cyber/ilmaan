<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 11.3: partner profiles (agency, influencer, school…), tiers reached by validated referrals,
 * materials to share, and rewards or promo codes reserved to partners (by tier) or to clients.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->unsignedSmallInteger('min_referrals'); // validated (paying) referrals needed
            $table->text('perks')->nullable(); // shown to partners
            $table->timestamps();
        });

        Schema::create('partner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('organization', 120);
            $table->string('kind', 20); // agency, influencer, school, company, other
            $table->string('website', 255)->nullable();
            $table->text('message')->nullable(); // the applicant's words
            $table->string('status', 20)->default('pending'); // pending, active, suspended
            $table->foreignId('form_submission_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('partner_materials', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('image_path'); // public "site" disk: made to be shared
            $table->string('caption', 500)->nullable(); // suggested text to post with it
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        foreach (['reward_rules', 'coupons'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('audience', 20)->default('all'); // all, clients, partners
                $table->foreignId('partner_tier_id')->nullable()->constrained()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['reward_rules', 'coupons'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('partner_tier_id');
                $table->dropColumn('audience');
            });
        }
        Schema::dropIfExists('partner_materials');
        Schema::dropIfExists('partner_profiles');
        Schema::dropIfExists('partner_tiers');
    }
};
