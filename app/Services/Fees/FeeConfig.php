<?php

namespace App\Services\Fees;

final readonly class FeeConfig
{
    public function __construct(
        public float $collectionRate,
        public int $collectionMin,
        public float $withdrawalRate,
        public int $withdrawalFixed,
    ) {}
}
