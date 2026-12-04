<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CDC 12.1: Mobile Money fee parameters, editable in the admin, never hard-coded.
        Schema::create('fee_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('collection_rate', 6, 4);   // 0.0390
            $table->unsignedInteger('collection_min');  // 8 FCFA
            $table->decimal('withdrawal_rate', 6, 4);   // 0.0320
            $table->unsignedInteger('withdrawal_fixed'); // 50 FCFA
            $table->unsignedInteger('batch_size');      // k, payments per withdrawal
            $table->unsignedInteger('rounding_step');   // 50 or 100 FCFA
            $table->unsignedInteger('small_amount_threshold'); // 1 500 FCFA
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_settings');
    }
};
