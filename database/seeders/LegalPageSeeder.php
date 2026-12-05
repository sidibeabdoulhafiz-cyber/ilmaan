<?php

namespace Database\Seeders;

use App\Enums\LegalPageKey;
use App\Models\LegalPage;
use Illuminate\Database\Seeder;

/**
 * The six group legal pages of CDC 6.1, created without text: TODO(owner) — reviewed texts to provide (Q09).
 * Until a version is published, each address shows an honest "being written" notice and is not indexed.
 */
class LegalPageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (LegalPageKey::cases() as $key) {
            LegalPage::query()->firstOrCreate(['entity_id' => null, 'key' => $key->value]);
        }
    }
}
