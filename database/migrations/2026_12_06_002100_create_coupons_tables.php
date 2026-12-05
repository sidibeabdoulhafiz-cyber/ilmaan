<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CDC 11.1: simple promo codes, applied to a quote before the client accepts it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('label', 120)->nullable();
            $table->foreignId('entity_id')->nullable()->constrained()->cascadeOnDelete(); // null: every entity
            $table->string('type', 20); // percent, fixed, free_service
            $table->unsignedInteger('value')->default(0); // percent or FCFA
            $table->string('free_service', 120)->nullable();
            $table->unsignedInteger('min_amount')->nullable();
            $table->boolean('first_order_only')->default(false);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('max_uses_per_client')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupon_pack', function (Blueprint $table) {
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pack_id')->constrained()->cascadeOnDelete();
            $table->primary(['coupon_id', 'pack_id']);
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('discount');
            $table->timestamps();
        });

        Schema::table('quotes', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('pack_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('discount')->default(0)->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn('discount');
        });
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupon_pack');
        Schema::dropIfExists('coupons');
    }
};
