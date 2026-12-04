<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brief_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained();
            $table->string('name', 120);
            $table->string('slug', 80);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
        });

        Schema::create('brief_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brief_template_id')->constrained()->cascadeOnDelete();
            $table->string('section', 80);
            $table->string('type', 20);
            $table->string('name', 60);
            $table->string('label', 255);
            $table->string('help', 255)->nullable();
            $table->string('example', 255)->nullable();
            $table->boolean('is_required')->default(false);
            $table->json('options')->nullable();
            $table->json('conditions')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['brief_template_id', 'name']);
        });

        Schema::create('briefs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brief_template_id')->constrained();
            $table->foreignId('entity_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('pack_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedSmallInteger('current_step')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('brief_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brief_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brief_question_id')->constrained()->cascadeOnDelete();
            $table->json('value')->nullable();
            $table->timestamps();
            $table->unique(['brief_id', 'brief_question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brief_answers');
        Schema::dropIfExists('briefs');
        Schema::dropIfExists('brief_questions');
        Schema::dropIfExists('brief_templates');
    }
};
