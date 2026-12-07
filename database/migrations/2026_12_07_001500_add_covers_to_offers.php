<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cover images for courses, packs and digital products, and a hero photo for each entity (D049). */
return new class extends Migration
{
    private const TABLES = ['courses', 'packs', 'digital_products'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('cover_path')->nullable();
                $table->json('cover_sizes')->nullable();
                $table->unsignedInteger('cover_width')->nullable();
                $table->unsignedInteger('cover_height')->nullable();
                $table->text('cover_placeholder')->nullable();
                $table->string('cover_alt', 200)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['cover_path', 'cover_sizes', 'cover_width', 'cover_height', 'cover_placeholder', 'cover_alt']);
            });
        }
    }
};
