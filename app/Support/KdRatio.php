<?php

namespace App\Support;

final class KdRatio
{
    /**
     * K/D比（キル数÷デス数）を小数点以下2桁で返す。
     * デスが0のときは割り算ができないので、キル数をそのまま使う。
     */
    public static function format(int $kills, int $deaths): string
    {
        return number_format($deaths === 0 ? $kills : $kills / $deaths, 2);
    }
}
