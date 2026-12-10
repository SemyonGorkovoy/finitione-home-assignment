<?php

use App\Support\Money;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\RoundingNecessaryException;

test('amounts come out with exactly two decimal places', function (BigDecimal|string $amount, string $expected) {
    expect(Money::format($amount))->toBe($expected);
})->with([
    'whole number' => [BigDecimal::of(21), '21.00'],
    'one place' => [BigDecimal::of('21.5'), '21.50'],
    'two places' => ['21.50', '21.50'],
    'zero' => [BigDecimal::zero(), '0.00'],
    'trailing zeros beyond two places' => ['21.500', '21.50'],
]);

test('an amount with fractions of a cent is refused, not rounded', function () {
    Money::format('21.505');
})->throws(RoundingNecessaryException::class);
