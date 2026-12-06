<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 13 and 13.2: web push managed by the application (one subscription per browser, with its topics),
 * notifications written in the admin, and per-entity activity counters used to send each entity's
 * news first to the people most interested in it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique(); // the endpoint is too long for a unique index
            $table->string('public_key', 255);
            $table->string('auth_token', 255);
            $table->string('content_encoding', 20)->default('aes128gcm');
            $table->json('topics'); // creative, academy, sawa, offers, projects
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('push_messages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80);
            $table->string('body', 200);
            $table->string('url', 2048)->nullable();
            $table->string('topic', 20);
            $table->foreignId('entity_id')->nullable()->constrained()->nullOnDelete(); // sent first to the most active on it
            $table->string('status', 20)->default('draft'); // draft, scheduled, sending, sent, cancelled
            $table->timestamp('scheduled_at')->nullable();
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('expired_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('user_activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('actions')->default(0); // payments, briefs, enrolments
            $table->unique(['user_id', 'entity_id', 'day']);
            $table->index(['entity_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activity');
        Schema::dropIfExists('push_messages');
        Schema::dropIfExists('push_subscriptions');
    }
};
