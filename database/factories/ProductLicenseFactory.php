<?php

namespace Database\Factories;

use App\Enums\LicenseStatus;
use App\Models\DigitalProduct;
use App\Models\ProductLicense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductLicense> */
class ProductLicenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'digital_product_id' => DigitalProduct::factory(),
            'user_id' => User::factory(),
            'code' => ProductLicense::newCode(),
            'status' => LicenseStatus::Active,
            'activated_at' => now(),
        ];
    }
}
