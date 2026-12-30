<?php

namespace App\Enums;

/**
 * 駐車場・送迎の有無。
 */
enum Availability: string
{
    case Yes = 'yes';
    case No = 'no';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'あり',
            self::No => 'なし',
            self::Unknown => '不明',
        };
    }
}
