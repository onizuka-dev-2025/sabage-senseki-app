<?php

namespace App\Enums;

/**
 * 前半戦・後半戦それぞれの勝敗。
 */
enum GameResult: string
{
    case Win = 'win';
    case Lose = 'lose';
    case Draw = 'draw';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Win => '勝ち',
            self::Lose => '負け',
            self::Draw => '引分',
            self::Unknown => '不明',
        };
    }
}
