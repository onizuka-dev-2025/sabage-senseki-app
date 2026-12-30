<?php

use App\Support\KdRatio;

test('K/D比は小数点以下2桁で、デスが0のときはキル数をそのまま使う', function (int $kills, int $deaths, string $expected) {
    expect(KdRatio::format($kills, $deaths))->toBe($expected);
})->with([
    '割り切れる' => [6, 4, '1.50'],
    '四捨五入する' => [11, 6, '1.83'],
    'デスが0' => [3, 0, '3.00'],
    'キルもデスも0' => [0, 0, '0.00'],
    'キルが0' => [0, 5, '0.00'],
]);
