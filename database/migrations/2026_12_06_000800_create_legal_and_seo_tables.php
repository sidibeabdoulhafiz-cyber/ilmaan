<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CDC 6.1: group legal pages (entity_id null) and optional per-entity additions.
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key', 30);
            $table->string('seo_description', 160)->nullable();
            $table->timestamps();
            $table->unique(['entity_id', 'key']);
        });

        // Version history: a published version is never edited, a new one is written instead.
        Schema::create('legal_page_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('legal_page_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->longText('body');
            $table->string('change_summary')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['legal_page_id', 'number']);
            $table->index(['legal_page_id', 'published_at']);
        });

        // CDC 5: 301 redirects managed from the admin (and recorded when an address changes).
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_url', 2048);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('legal_acceptances')->nullable()->after('terms_accepted_at');
        });

        foreach (['packs', 'portfolio_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('seo_title', 70)->nullable();
                $table->string('seo_description', 160)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['packs', 'portfolio_items'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['seo_title', 'seo_description']));
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('legal_acceptances'));
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('legal_page_versions');
        Schema::dropIfExists('legal_pages');
    }
};
