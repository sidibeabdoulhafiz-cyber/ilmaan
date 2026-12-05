<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** ILMAAN Soft is open (owner, 05/12/2026): no more waiting list; first texts unless already edited in the admin. */
return new class extends Migration
{
    public function up(): void
    {
        $entityId = DB::table('entities')->where('slug', 'soft')->value('id');
        if ($entityId === null) {
            return;
        }
        DB::table('entities')->where('id', $entityId)->where('status', 'coming_soon')->update(['status' => 'active', 'updated_at' => now()]);

        $defaults = [
            'seo' => [['title' => 'ILMAAN Soft — Bientôt'], ['title' => 'ILMAAN Soft — Applications, SaaS et sites web']],
            'hero' => [['title' => 'ILMAAN Soft arrive bientôt'], [
                'title' => 'Applications, SaaS et sites web',
                'text' => 'La création de solutions numériques, de l’idée à la mise en ligne.',
                'cta' => ['label' => 'Parler de mon projet', 'url' => '/soft#contact'],
                'secondary_cta' => ['label' => 'Voir nos réalisations', 'url' => '/soft/portfolio'],
            ]],
            'header' => [['logo_text' => 'ILMAAN Soft'], [
                'menu' => [['label' => 'Réalisations', 'url' => '/soft/portfolio'], ['label' => 'Contact', 'url' => '/soft#contact']],
                'cta' => ['label' => 'Parler de mon projet', 'url' => '/soft#contact'],
            ]],
        ];
        foreach ($defaults as $key => [$seeded, $launch]) {
            $row = DB::table('app_settings')->where('entity_id', $entityId)->where('key', $key)->first();
            $value = $row === null ? [] : (array) json_decode((string) $row->value, true);
            if (array_intersect_assoc(array_filter($seeded, 'is_string'), $value) !== array_filter($seeded, 'is_string')) {
                continue; // Edited in the admin.
            }
            if ($key === 'header' && isset($value['menu'])) {
                continue;
            }
            $merged = json_encode([...$value, ...$launch]);
            if ($row === null) {
                DB::table('app_settings')->insert(['entity_id' => $entityId, 'key' => $key, 'group' => $key, 'value' => $merged, 'created_at' => now(), 'updated_at' => now()]);
            } else {
                DB::table('app_settings')->where('id', $row->id)->update(['value' => $merged, 'updated_at' => now()]);
            }
        }
        // The group's hero no longer announces Soft as coming (only if the seeded sentence is untouched).
        $portalHero = DB::table('app_settings')->where('key', 'hero')->whereIn('entity_id', DB::table('entities')->where('is_portal', true)->select('id'))->first();
        $hero = $portalHero === null ? [] : (array) json_decode((string) $portalHero->value, true);
        if (($hero['text'] ?? null) === 'Un groupe, quatre entités : le branding avec Creative, la formation avec Academy et bientôt l’événementiel avec Sawa et les solutions numériques avec Soft.') {
            DB::table('app_settings')->where('id', $portalHero->id)->update(['value' => json_encode([...$hero, 'text' => 'Un groupe, quatre entités : le branding avec Creative, la formation avec Academy, les solutions numériques avec Soft et bientôt l’événementiel avec Sawa.']), 'updated_at' => now()]);
        }
        Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
    }

    public function down(): void
    {
        // Content: nothing to undo.
    }
};
