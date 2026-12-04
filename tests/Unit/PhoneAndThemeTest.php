<?php

use App\Support\Phone;
use App\Support\ThemeValue;

it('normalises Ivorian phone numbers', function (string $input, string $expected) {
    expect(Phone::normalize($input))->toBe($expected);
})->with([
    ['07 08 09 10 11', '+2250708091011'],
    ['+225 07 08 09 10 11', '+2250708091011'],
    ['00225 0708091011', '+2250708091011'],
    ['2250708091011', '+2250708091011'],
]);

it('accepts only safe theme values', function (string $value, bool $safe) {
    expect(ThemeValue::isSafe($value))->toBe($safe);
})->with([
    ['#0a4dad', true],
    ['0.75rem', true],
    ["system-ui, 'Segoe UI', sans-serif", true],
    ['red;}body{display:none', false],
    ['url(javascript:alert(1))', false],
    ['expression(alert(1))', false],
]);
