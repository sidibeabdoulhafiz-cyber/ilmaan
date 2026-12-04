<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            EntitySeeder::class,
            CreativeCatalogSeeder::class,
            FormSeeder::class,
            BriefTemplateSeeder::class,
            RolesAndPermissionsSeeder::class,
            DemoUserSeeder::class,
        ]);
    }
}
