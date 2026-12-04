<?php

use App\Services\Fees\FeeCalculator;
use App\Services\Fees\FeeConfig;

function annexCalculator(): FeeCalculator
{
    return new FeeCalculator(new FeeConfig(0.039, 8, 0.032, 50));
}

it('matches the annex A table', function (int $net, int $k10, int $r50, int $r100, int $k1) {
    $calc = annexCalculator();
    $min = $calc->minimumPrice($net, 10);

    expect($min)->toBe($k10)
        ->and($calc->roundUp($min, 50))->toBe($r50)
        ->and($calc->roundUp($min, 100))->toBe($r100)
        ->and($calc->minimumPrice($net, 1))->toBe($k1);
})->with([
    [250, 275, 300, 300, 323],
    [500, 544, 550, 600, 593],
    [1000, 1082, 1100, 1100, 1130],
]);

it('always returns a net at least equal to the target', function (int $net, int $k) {
    $calc = annexCalculator();
    $price = $calc->minimumPrice($net, $k);

    expect($calc->net($price, $k))->toBeGreaterThanOrEqual($net)
        ->and($calc->net($price - 1, $k))->toBeLessThan($net);
})->with([100, 777, 1500, 25000, 150000])->with([1, 3, 10, 50]);

it('applies the collection minimum on tiny amounts', function () {
    expect(annexCalculator()->collectionFee(100))->toBe(8)
        ->and(annexCalculator()->collectionFee(1000))->toBe(39);
});

it('tends to about net / 0.9302 (~1 075) for very grouped withdrawals', function () {
    expect(annexCalculator()->minimumPrice(1000, 100000))->toBeBetween(1075, 1076);
});
