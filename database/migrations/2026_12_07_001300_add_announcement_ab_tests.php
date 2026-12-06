<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 18 phase 4: A/B tests of banners. A variant belongs to an announcement and takes its place for part of the visitors;
 * views and clicks are counted per day, without personal data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('variant_of_id')->nullable()->after('id')->constrained('announcements')->cascadeOnDelete();
        });

        Schema::create('announcement_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->unique(['announcement_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_stats');
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_of_id');
        });
    }
};
