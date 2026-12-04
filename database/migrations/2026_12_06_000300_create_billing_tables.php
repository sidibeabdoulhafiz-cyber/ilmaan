<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('entity_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('pack_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->date('valid_until')->nullable();
            $table->unsignedTinyInteger('deposit_percent')->default(50);
            $table->unsignedInteger('total')->default(0); // FCFA, all inclusive
            $table->text('notes')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('entity_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20); // deposit, balance, full
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('unpaid');
            $table->date('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->string('gateway', 20);
            $table->uuid('idempotency_key')->unique();
            $table->string('provider_session_id')->nullable()->index();
            $table->string('provider_payment_id')->nullable()->index();
            $table->unsignedInteger('amount');
            $table->string('currency', 3)->default('XOF');
            $table->decimal('charged', 12, 2)->nullable();
            $table->decimal('fee', 12, 2)->nullable();
            $table->decimal('net_amount', 12, 2)->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('checkout_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event', 60);
            $table->string('event_key', 190); // provider id of the event or transaction, for idempotency
            $table->boolean('signature_valid');
            $table->longText('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'event', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
    }
};
