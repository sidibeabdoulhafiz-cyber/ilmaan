<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CDC 10 and 17: entity → case study → albums of images, daily view counters, hearts. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained();
            $table->string('slug', 120);
            $table->string('title', 160);
            $table->string('client_name', 120)->nullable();
            $table->string('client_logo_path')->nullable();
            $table->string('category', 60)->nullable()->index();
            $table->string('sector', 80)->nullable()->index();
            $table->text('mission')->nullable();
            $table->json('deliverables')->nullable();
            $table->json('tags')->nullable();
            $table->date('realised_on')->nullable();
            $table->text('testimonial')->nullable();
            $table->string('testimonial_author', 120)->nullable();
            $table->unsignedBigInteger('cover_image_id')->nullable();
            $table->boolean('client_consent')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
        });

        Schema::create('portfolio_albums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_item_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('layout', 20)->default('mosaic');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('portfolio_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_album_id')->constrained()->cascadeOnDelete();
            $table->string('path', 160);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->json('sizes');
            $table->text('placeholder');
            $table->string('alt', 255)->nullable();
            $table->string('caption', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('portfolio_view_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_item_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('visitors')->default(0);
            $table->unique(['portfolio_item_id', 'day']);
        });

        Schema::create('portfolio_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['portfolio_item_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_reactions');
        Schema::dropIfExists('portfolio_view_stats');
        Schema::dropIfExists('portfolio_images');
        Schema::dropIfExists('portfolio_albums');
        Schema::dropIfExists('portfolio_items');
    }
};
