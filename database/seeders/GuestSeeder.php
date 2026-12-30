<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Field;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ゲストログイン用の共用アカウントと、見本の戦績。
 * 何度実行しても、見本の戦績を作り直すだけで増えない。
 */
class GuestSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $guest = User::query()->firstWhere('role', UserRole::Guest)
                ?? User::query()->forceCreate([
                    'nickname' => 'ゲスト',
                    'email' => 'guest@example.com',
                    'password' => Str::random(40),
                    'role' => UserRole::Guest,
                ]);

            $guest->battleDays()->delete();

            // [何日前, フィールド名, コメント, ゲーム]（戦績はすべて架空）
            // ゲームは [前半キル, 前半デス, 前半の勝敗, 後半キル, 後半デス, 後半の勝敗]
            $days = [
                [84, 'LAGGOON CITY RE:2', '久しぶりの参加。前に出すぎて、すぐやられた。', [[1, 2, 'lose', 0, 2, 'lose'], [1, 1, 'win', 1, 2, 'lose'], [2, 2, 'draw', 0, 1, 'unknown']]],
                [63, 'BLKFOX AIRSOFT FIELD 福生店', '屋内は角の確認が大事。', [[2, 2, 'win', 1, 1, 'lose'], [1, 2, 'lose', 2, 1, 'win']]],
                [42, 'LAGGOON CITY RE:2', null, [[2, 1, 'win', 2, 2, 'lose'], [3, 2, 'win', 1, 1, 'draw'], [1, 1, 'lose', 2, 1, 'win']]],
                [21, 'OPS', '味方と声をかけ合うと、裏を取られにくい。', [[2, 1, 'win', 3, 1, 'win'], [1, 2, 'lose', 2, 1, 'win']]],
                [7, 'LAGGOON CITY RE:2', '3ゲーム目は落ち着いて動けた。', [[2, 1, 'win', 1, 1, 'unknown'], [1, 1, 'lose', 1, 2, 'lose'], [3, 0, 'win', 3, 1, 'win']]],
            ];

            foreach ($days as [$daysAgo, $fieldName, $comment, $games]) {
                $day = $guest->battleDays()->create([
                    'field_id' => Field::query()->where('name', $fieldName)->sole()->id,
                    'played_on' => today()->subDays($daysAgo),
                    'comment' => $comment,
                ]);

                foreach ($games as $game) {
                    $day->games()->create(array_combine([
                        'first_half_kills', 'first_half_deaths', 'first_half_result',
                        'second_half_kills', 'second_half_deaths', 'second_half_result',
                    ], $game));
                }
            }
        });
    }
}
