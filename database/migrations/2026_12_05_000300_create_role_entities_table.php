<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('label')->nullable()->after('name');
            $table->boolean('is_team')->default(false)->after('guard_name');
            $table->boolean('all_entities')->default(false)->after('is_team');
        });

        Schema::create('role_entities', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_entities');
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['label', 'is_team', 'all_entities']);
        });
    }
};
