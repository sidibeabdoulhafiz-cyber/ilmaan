<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Packs belong to a category (branding, tournament graphics…), shown in separate groups (owner, 05/12/2026).
 * A category lists the brief questionnaires that fit its packs, so a tournament pack never leads to a logo brief.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pack_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('slug', 80);
            $table->string('tagline', 160)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
        });

        Schema::create('brief_template_pack_category', function (Blueprint $table) {
            $table->foreignId('pack_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brief_template_id')->constrained()->cascadeOnDelete();
            $table->primary(['pack_category_id', 'brief_template_id']);
        });

        Schema::table('packs', function (Blueprint $table) {
            $table->foreignId('pack_category_id')->nullable()->after('entity_id')->constrained()->nullOnDelete();
            $table->string('volume_label', 80)->nullable()->after('features'); // e.g. "15 créations maximum"
        });
    }

    public function down(): void
    {
        Schema::table('packs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pack_category_id');
            $table->dropColumn('volume_label');
        });
        Schema::dropIfExists('brief_template_pack_category');
        Schema::dropIfExists('pack_categories');
    }
};
