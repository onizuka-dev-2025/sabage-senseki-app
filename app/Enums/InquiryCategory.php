<?php

namespace App\Enums;

enum InquiryCategory: string
{
    case Bug = 'bug';
    case Request = 'request';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Bug => '不具合の報告',
            self::Request => '機能の要望',
            self::Other => 'その他',
        };
    }
}
