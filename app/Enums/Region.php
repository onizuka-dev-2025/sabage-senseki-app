<?php

namespace App\Enums;

/**
 * フィールド一覧の絞り込みに使う地域。DB には持たず、都道府県から決める。
 */
enum Region: string
{
    case Hokkaido = 'hokkaido';
    case Tohoku = 'tohoku';
    case Kanto = 'kanto';
    case Hokuriku = 'hokuriku';
    case Tokai = 'tokai';
    case Kansai = 'kansai';
    case Chugoku = 'chugoku';
    case Shikoku = 'shikoku';
    case Kyushu = 'kyushu';
    case Okinawa = 'okinawa';

    public function label(): string
    {
        return match ($this) {
            self::Hokkaido => '北海道',
            self::Tohoku => '東北',
            self::Kanto => '関東',
            self::Hokuriku => '北陸甲信越',
            self::Tokai => '東海',
            self::Kansai => '関西',
            self::Chugoku => '中国',
            self::Shikoku => '四国',
            self::Kyushu => '九州',
            self::Okinawa => '沖縄',
        };
    }

    /**
     * @return list<string>
     */
    public function prefectures(): array
    {
        return match ($this) {
            self::Hokkaido => ['北海道'],
            self::Tohoku => ['青森県', '岩手県', '宮城県', '秋田県', '山形県', '福島県'],
            self::Kanto => ['茨城県', '栃木県', '群馬県', '埼玉県', '千葉県', '東京都', '神奈川県'],
            self::Hokuriku => ['新潟県', '富山県', '石川県', '福井県', '山梨県', '長野県'],
            self::Tokai => ['岐阜県', '静岡県', '愛知県', '三重県'],
            self::Kansai => ['滋賀県', '京都府', '大阪府', '兵庫県', '奈良県', '和歌山県'],
            self::Chugoku => ['鳥取県', '島根県', '岡山県', '広島県', '山口県'],
            self::Shikoku => ['徳島県', '香川県', '愛媛県', '高知県'],
            self::Kyushu => ['福岡県', '佐賀県', '長崎県', '熊本県', '大分県', '宮崎県', '鹿児島県'],
            self::Okinawa => ['沖縄県'],
        };
    }
}
