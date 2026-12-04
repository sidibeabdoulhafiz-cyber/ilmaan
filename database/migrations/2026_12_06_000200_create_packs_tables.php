<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug', 80);
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->json('features')->nullable();            // list of included deliverables
            $table->unsignedInteger('price')->nullable();    // FCFA, all inclusive; null = "sur devis" (Q03)
            $table->string('delivery_label')->nullable();    // "5 à 7 jours"
            $table->unsignedSmallInteger('delivery_days')->nullable(); // business days, upper bound
            $table->unsignedSmallInteger('logo_proposals')->nullable();
            $table->unsignedSmallInteger('revisions_included')->default(2);
            $table->unsignedInteger('extra_revision_price')->nullable(); // null = on quote
            $table->string('tracking_mode', 20)->default('light_preview');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
        });

        Schema::create('pack_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pack_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('price')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pack_options');
        Schema::dropIfExists('packs');
    }
};
