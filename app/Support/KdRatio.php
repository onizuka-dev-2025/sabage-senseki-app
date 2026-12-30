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
        return number_format(self::value($kills, $deaths), 2);
    }

    /**
     * 並べ替えやグラフに使う、丸める前の値。
     */
    public static function value(int $kills, int $deaths): float
    {
        return $deaths === 0 ? (float) $kills : $kills / $deaths;
    }
}
