<?php

namespace Database\Seeders;

use App\Enums\LegalPageKey;
use App\Models\LegalPage;
use App\Models\LegalPageVersion;
use Illuminate\Database\Seeder;

/**
 * Draft texts of the six group legal pages, written for ILMAAN at the owner's request (D062).
 * They are never published here: the owner fills in the « [À COMPLÉTER] » parts, has them reviewed
 * by a lawyer (Q09) and publishes them from the admin. A page that already has a version is left alone.
 */
class LegalDraftSeeder extends Seeder
{
    public const SUMMARY = 'Projet rédigé pour ILMAAN : compléter les passages « [À COMPLÉTER] » et faire relire par un juriste avant de publier.';

    public function run(): void
    {
        foreach (LegalPageKey::cases() as $key) {
            $page = LegalPage::query()->whereNull('entity_id')->where('key', $key->value)->first();
            $file = database_path('seeders/legal/'.$key->value.'.md');
            if ($page === null || ! is_file($file) || LegalPageVersion::query()->where('legal_page_id', $page->id)->exists()) {
                continue;
            }

            LegalPageVersion::query()->create([
                'legal_page_id' => $page->id,
                'number' => 1,
                'body' => trim((string) file_get_contents($file)),
                'change_summary' => self::SUMMARY,
                'published_at' => null,
            ]);
        }
    }
}
