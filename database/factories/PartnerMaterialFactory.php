<?php

namespace Database\Factories;

use App\Models\PartnerMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerMaterial> */
class PartnerMaterialFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => 'Visuel de rentrée', 'image_path' => PartnerMaterial::UPLOADS.'/visuel.webp', 'caption' => 'Formez-vous avec ILMAAN.', 'is_published' => true];
    }
}
