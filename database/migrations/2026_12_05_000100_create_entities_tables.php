<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 60)->unique();
            $table->string('status', 20)->default('active'); // EntityStatus enum
            $table->boolean('is_portal')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('entity_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->string('host')->unique();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('group', 40);
            $table->string('key', 100);
            $table->json('value')->nullable();
            $table->timestamps();
            $table->unique(['entity_id', 'key']);
            $table->index('group');
        });

        Schema::create('waitlist_signups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->timestamps();
            $table->unique(['entity_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_signups');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('entity_domains');
        Schema::dropIfExists('entities');
    }
};
