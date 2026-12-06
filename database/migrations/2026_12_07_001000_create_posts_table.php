<?php

use App\Models\Entity;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * CDC 5 (phase 2): the « Conseils » blog of each entity, with related articles.
 * Also gives the communication manager the campaign rights CDC 13.1 names them for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('slug', 80);
            $table->string('excerpt', 300)->nullable();
            $table->longText('body'); // Markdown
            $table->string('cover_path')->nullable(); // WebP set on the portfolio disk
            $table->json('cover_sizes')->nullable();
            $table->unsignedInteger('cover_width')->nullable();
            $table->unsignedInteger('cover_height')->nullable();
            $table->text('cover_placeholder')->nullable();
            $table->string('cover_alt', 200)->nullable();
            $table->json('related_post_ids')->nullable(); // chosen in the admin; else the latest of the entity
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
            $table->index(['entity_id', 'is_published', 'published_at']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::for(['posts'], Permissions::ACTIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        Role::query()->where('name', Role::ADMIN)->first()?->givePermissionTo(Permissions::for(['posts'], Permissions::ACTIONS));
        foreach (Entity::query()->pluck('slug') as $slug) {
            Role::query()->where('name', $slug.'-manager')->first()?->givePermissionTo(Permissions::for(['posts'], ['view', 'create', 'update', 'delete', 'publish']));
        }
        Role::query()->where('name', 'communication-manager')->first()?->givePermissionTo(array_merge(
            Permissions::for(['posts'], ['view', 'create', 'update', 'delete', 'publish']),
            Permissions::for(['campaigns'], Permissions::ACTIONS),
        ));
        Role::query()->where('name', 'editor')->first()?->givePermissionTo(Permissions::for(['posts'], ['view', 'create', 'update']));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Permission::query()->where('name', 'like', 'posts.%')->delete();
    }
};
