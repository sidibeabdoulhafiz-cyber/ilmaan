<?php

namespace App\Services\Fees;

/**
 * Exact Mobile Money fee maths of CDC annex A (not the "+8 %" approximation).
 */
final class FeeCalculator
{
    public function __construct(private FeeConfig $c) {}

    public function collectionFee(int $gross): int
    {
        return max((int) ceil(round($gross * $this->c->collectionRate, 6)), $this->c->collectionMin);
    }

    /** Net received for ONE payment; the fixed withdrawal fee is shared by $batch payments. */
    public function net(int $gross, int $batch): float
    {
        $afterCollection = $gross - $this->collectionFee($gross);

        return $afterCollection * (1 - $this->c->withdrawalRate)
            - $this->c->withdrawalFixed / max($batch, 1);
    }

    /** Estimated withdrawal fee for one payment: variable part plus fixed part divided by k. */
    public function withdrawalFee(int $gross, int $batch): float
    {
        $afterCollection = $gross - $this->collectionFee($gross);

        return $afterCollection * $this->c->withdrawalRate + $this->c->withdrawalFixed / max($batch, 1);
    }

    /** Smallest price whose net is at least $targetNet. */
    public function minimumPrice(int $targetNet, int $batch): int
    {
        $fixedShare = $this->c->withdrawalFixed / max($batch, 1);
        $price = (int) floor(($targetNet + $fixedShare)
            / ((1 - $this->c->collectionRate) * (1 - $this->c->withdrawalRate)));

        while ($this->net($price, $batch) < $targetNet) {
            $price++;
        }

        return $price;
    }

    public function roundUp(int $price, int $step): int
    {
        return (int) (ceil($price / max($step, 1)) * max($step, 1));
    }
}
