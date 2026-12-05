<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            EntitySeeder::class,
            BriefTemplateSeeder::class, // before the catalogue: pack categories link to questionnaires
            CreativeCatalogSeeder::class,
            FormSeeder::class,
            LegalPageSeeder::class,
            RolesAndPermissionsSeeder::class,
            DemoUserSeeder::class,
        ]);
    }
}
