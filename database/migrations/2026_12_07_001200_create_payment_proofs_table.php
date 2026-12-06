<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 12, plan B: the client pays by Mobile Money transfer, uploads the receipt and its reference,
 * and a manager approves it. Off until ILMAAN gives the numbers to pay to (Q52).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete(); // created on approval
            $table->string('operator', 20);
            $table->string('reference', 60);
            $table->unsignedInteger('amount'); // what the invoice asked when the proof was sent
            $table->string('screenshot_path'); // private disk
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->string('rejection_reason', 300)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['operator', 'reference']); // one transfer pays one invoice only
            $table->index(['status', 'id']);
        });

        if (! DB::table('app_settings')->whereNull('entity_id')->where('key', 'manual_payment')->exists()) {
            DB::table('app_settings')->insert([
                'entity_id' => null, 'group' => 'global', 'key' => 'manual_payment',
                'value' => json_encode(['enabled' => false, 'accounts' => [], 'instructions' => null]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_proofs');
        DB::table('app_settings')->whereNull('entity_id')->where('key', 'manual_payment')->delete();
    }
};
