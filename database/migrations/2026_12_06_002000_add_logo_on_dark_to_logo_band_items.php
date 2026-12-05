<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A light logo (white ink on a see-through background) is shown on a dark tile (CDC 6.5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logo_band_items', function (Blueprint $table) {
            $table->boolean('logo_on_dark')->default(false)->after('logo_height');
        });
    }

    public function down(): void
    {
        Schema::table('logo_band_items', function (Blueprint $table) {
            $table->dropColumn('logo_on_dark');
        });
    }
};
