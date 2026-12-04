<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained();
            $table->string('name', 120);
            $table->string('slug', 80);
            $table->string('request_type', 30);
            $table->text('intro')->nullable();
            $table->string('submit_label', 60)->nullable();
            $table->json('recipients')->nullable();
            $table->unsignedSmallInteger('sla_hours')->nullable();
            $table->text('confirmation_message')->nullable();
            $table->string('autoreply_subject', 190)->nullable();
            $table->text('autoreply_body')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
        });

        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('name', 60);
            $table->string('label', 190);
            $table->string('help', 255)->nullable();
            $table->string('placeholder', 190)->nullable();
            $table->boolean('is_required')->default(false);
            $table->json('options')->nullable();
            $table->json('conditions')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['form_id', 'name']);
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->json('data');
            $table->string('email', 190)->nullable()->index();
            $table->string('status', 20)->default('new')->index();
            $table->text('notes')->nullable();
            $table->string('source_path', 255)->nullable();
            $table->json('utm')->nullable();
            $table->string('device', 10)->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('form_fields');
        Schema::dropIfExists('forms');
    }
};
