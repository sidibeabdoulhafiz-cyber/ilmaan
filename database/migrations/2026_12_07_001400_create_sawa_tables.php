<?php

use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * CDC 9.4: Sawa catalogue of spaces and services, availability calendar, booking requests turned into an event quote with a deposit.
 * Generic on purpose until the detailed concept (Q12): any entity may use it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // field, room, venue, service
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->string('summary', 200)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedInteger('price')->nullable(); // FCFA per unit; null: on quote only
            $table->string('price_unit', 10); // hour, day, night, event
            $table->unsignedTinyInteger('deposit_percent')->default(50);
            $table->string('cover_path')->nullable();
            $table->json('cover_sizes')->nullable();
            $table->unsignedInteger('cover_width')->nullable();
            $table->unsignedInteger('cover_height')->nullable();
            $table->text('cover_placeholder')->nullable();
            $table->string('cover_alt', 200)->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
        });

        // The photos that sell the place (the owner's wish: "pour Sawa c'est l'image qui parle").
        Schema::create('space_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->json('sizes');
            $table->text('placeholder');
            $table->string('alt', 200)->nullable();
            $table->string('caption', 160)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('space_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason', 120)->nullable(); // staff only
            $table->timestamps();
            $table->index(['space_id', 'starts_at']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('space_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('guests')->nullable();
            $table->string('event_type', 120)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('requested');
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->text('decline_reason')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->index(['space_id', 'status', 'starts_at']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::for(['bookings'], Permissions::ACTIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        Role::query()->where('name', Role::ADMIN)->first()?->givePermissionTo(Permissions::for(['bookings'], Permissions::ACTIONS));
        // The Sawa manager runs spaces and bookings and writes the event quote (CDC 3.1: "même logique pour espaces et réservations").
        Role::query()->where('name', 'sawa-manager')->first()?->givePermissionTo(array_merge(
            Permissions::for(['bookings'], Permissions::ACTIONS),
            Permissions::for(['quotes'], ['view', 'create', 'update']),
        ));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('space_closures');
        Schema::dropIfExists('space_images');
        Schema::dropIfExists('spaces');
        Permission::query()->where('name', 'like', 'bookings.%')->delete();
    }
};
