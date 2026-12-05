<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A chosen pack opens its own brief questionnaire directly (owner, 05/12/2026).
 * Starting links for the branding packs, read from their promise: Starter is a logo, the others a full identity.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packs', function (Blueprint $table): void {
            $table->foreignId('brief_template_id')->nullable()->after('pack_category_id')->constrained()->nullOnDelete();
        });

        $creativeId = DB::table('entities')->where('slug', 'creative')->value('id');
        if ($creativeId === null) {
            return;
        }
        $template = fn (string $slug) => DB::table('brief_templates')->where('entity_id', $creativeId)->where('slug', $slug)->value('id');
        foreach (['starter' => 'logo', 'essentiel' => 'identite-complete', 'premium' => 'identite-complete', 'signature' => 'identite-complete'] as $pack => $slug) {
            DB::table('packs')->where('entity_id', $creativeId)->where('slug', $pack)->whereNull('brief_template_id')->update(['brief_template_id' => $template($slug)]);
        }
    }

    public function down(): void
    {
        Schema::table('packs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('brief_template_id');
        });
    }
};
