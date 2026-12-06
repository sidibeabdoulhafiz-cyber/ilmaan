<?php

use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * CDC 9.3 and 17: digital products (e.g. Job Starter: PDF guide and toolbox) and their licences:
 * one per purchase, or an access code handed out by the team and claimed by its holder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained();
            $table->string('title', 120);
            $table->string('slug', 80);
            $table->string('tagline', 200)->nullable();
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->unsignedInteger('price')->nullable(); // FCFA, all included; 0 = free; null = not sold online
            $table->string('file_path')->nullable(); // private file, downloaded through a short-lived signed link
            $table->string('access_url', 2048)->nullable(); // e.g. the toolbox, revealed to licence holders only
            $table->text('access_instructions')->nullable();
            $table->unsignedSmallInteger('max_downloads')->nullable(); // per licence; null = no limit
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
        });

        Schema::create('product_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null: access code not yet claimed
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 20)->unique();
            $table->string('status', 20)->default('pending'); // pending (unpaid), active, revoked
            $table->string('note', 120)->nullable(); // who a code was handed to
            $table->timestamp('activated_at')->nullable();
            $table->unsignedSmallInteger('download_count')->default(0);
            $table->timestamp('last_downloaded_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'digital_product_id']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::for(['products'], Permissions::ACTIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach ([Role::ADMIN, 'academy-manager'] as $role) {
            Role::query()->where('name', $role)->first()?->givePermissionTo(Permissions::for(['products'], Permissions::ACTIONS));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('product_licenses');
        Schema::dropIfExists('digital_products');
        Permission::query()->where('name', 'like', 'products.%')->delete();
    }
};
