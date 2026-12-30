<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Enums\IndoorOutdoor;
use App\Models\Field;
use Illuminate\Database\Seeder;

/**
 * 動作確認用の架空のフィールド。実在のフィールドではない。
 */
class FieldSeeder extends Seeder
{
    public function run(): void
    {
        // [名前, 都道府県, 緯度, 経度, 区分, 駐車場, 送迎]（緯度・経度は各都道府県のおおよその位置）
        $fields = [
            ['テスト用フィールドA', '大阪府', 34.69, 135.52, IndoorOutdoor::Outdoor, Availability::Yes, Availability::No],
            ['テスト用フィールドB', '東京都', 35.69, 139.69, IndoorOutdoor::Indoor, Availability::No, Availability::Unknown],
            ['テスト用フィールドC', '千葉県', 35.60, 140.12, IndoorOutdoor::Outdoor, Availability::Yes, Availability::Yes],
            ['テスト用フィールドD', '兵庫県', 34.69, 135.18, IndoorOutdoor::Both, Availability::Unknown, Availability::Unknown],
        ];

        foreach ($fields as [$name, $prefecture, $latitude, $longitude, $type, $parking, $shuttle]) {
            Field::query()->updateOrCreate(['name' => $name], [
                'prefecture' => $prefecture,
                'address' => $prefecture.'（テスト用の住所）',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'indoor_outdoor' => $type,
                'has_parking' => $parking,
                'has_shuttle' => $shuttle,
                'is_published' => true,
            ]);
        }
    }
}
