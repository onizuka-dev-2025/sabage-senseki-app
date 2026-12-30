<?php

namespace App\Enums;

enum UserRole: string
{
    case General = 'general';
    case Admin = 'admin';

    /** ゲストログインで使う共用アカウント。見るだけで、記録の追加・編集・削除はできない */
    case Guest = 'guest';
}
