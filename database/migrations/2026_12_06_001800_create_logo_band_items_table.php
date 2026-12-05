<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CDC 6.5: logos of clients and partners shown in a scrolling band, per entity. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logo_band_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('logo_path')->nullable();
            $table->unsignedSmallInteger('logo_width')->nullable();
            $table->unsignedSmallInteger('logo_height')->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('type', 30)->default('client');
            $table->foreignId('portfolio_item_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('display_consent')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('entity_logo_band_item', function (Blueprint $table) {
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('logo_band_item_id')->constrained()->cascadeOnDelete();
            $table->primary(['entity_id', 'logo_band_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_logo_band_item');
        Schema::dropIfExists('logo_band_items');
    }
};
