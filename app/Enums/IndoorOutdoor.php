<?php

namespace App\Enums;

enum IndoorOutdoor: string
{
    case Indoor = 'indoor';
    case Outdoor = 'outdoor';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Indoor => '屋内',
            self::Outdoor => '屋外',
            self::Both => '屋内・屋外',
        };
    }
}
