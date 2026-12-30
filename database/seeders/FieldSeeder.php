<?php

namespace Database\Seeders;

use App\Models\Field;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * フィールドの初期データを database/data/fields.csv から取り込む。
 * CSV は、各フィールドの公式サイトで確かめた事実だけをまとめたもの。
 */
class FieldSeeder extends Seeder
{
    private const COLUMNS = [
        'name', 'prefecture', 'address', 'latitude', 'longitude', 'official_url', 'business_hours',
        'indoor_outdoor', 'has_parking', 'has_shuttle', 'source_url', 'fetched_on',
    ];

    public function run(): void
    {
        $file = fopen(database_path('data/fields.csv'), 'r')
            ?: throw new RuntimeException('fields.csv を開けません。');

        DB::transaction(function () use ($file): void {
            fgetcsv($file, escape: ''); // 見出しの行は読み飛ばす

            while ($values = fgetcsv($file, escape: '')) {
                $row = array_combine(self::COLUMNS, $values);

                $field = Field::query()->updateOrCreate(
                    ['name' => $row['name']],
                    [...Arr::except($row, ['name', 'source_url', 'fetched_on']), 'is_published' => true],
                );

                $field->source()->updateOrCreate([], Arr::only($row, ['source_url', 'fetched_on']));
            }
        });

        fclose($file);
    }
}
