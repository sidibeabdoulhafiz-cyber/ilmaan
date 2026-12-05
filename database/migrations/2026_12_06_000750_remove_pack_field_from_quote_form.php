<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The starter quote form asked for a service and a pack: they are unrelated (owner, 05/12/2026).
 * Removes the seeded pack field from existing installs; packs keep their own pages.
 */
return new class extends Migration
{
    public function up(): void
    {
        $formIds = DB::table('forms')
            ->join('entities', 'entities.id', '=', 'forms.entity_id')
            ->where('entities.slug', 'creative')->where('forms.slug', 'devis')
            ->pluck('forms.id');

        DB::table('form_fields')->whereIn('form_id', $formIds)->where('name', 'pack')->where('type', 'pack')->delete();
    }

    public function down(): void
    {
        // Not restored: the field can be added back from the admin.
    }
};
