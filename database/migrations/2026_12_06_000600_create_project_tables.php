<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CDC 9.2 and 17: Creative project tracking (stages, decisions history, comments). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('entity_id')->constrained();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brief_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pack_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->string('status', 20)->default('active')->index();
            $table->string('tracking_mode', 20);
            $table->foreignId('designer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('designer_name', 120)->nullable();
            $table->unsignedSmallInteger('revisions_included')->default(0);
            $table->date('due_on')->nullable();
            $table->string('delivery_url', 2048)->nullable();
            $table->string('delivery_path')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('project_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 30);
            $table->unsignedTinyInteger('position');
            $table->string('status', 20)->default('pending');
            $table->string('preview_path')->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'stage']);
        });

        Schema::create('project_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_stage_id')->constrained()->cascadeOnDelete();
            $table->string('decision', 20);
            $table->string('channel', 20);
            $table->text('comment')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 120);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('project_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('from_team');
            $table->text('body');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_comments');
        Schema::dropIfExists('project_decisions');
        Schema::dropIfExists('project_stages');
        Schema::dropIfExists('projects');
    }
};
