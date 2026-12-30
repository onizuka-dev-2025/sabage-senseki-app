<?php

use App\Models\BattleDay;
use App\Models\Field;
use App\Models\Game;
use App\Models\User;
use Livewire\Livewire;

function recordDay(User $user, Field $field, string $date, int $kills, int $deaths, int $games = 1): BattleDay
{
    $day = BattleDay::factory()->for($user)->for($field)->create(['played_on' => $date]);
    Game::factory()->for($day)->create([
        'first_half_kills' => $kills, 'second_half_kills' => 0,
        'first_half_deaths' => 0, 'second_half_deaths' => $deaths,
    ]);
    Game::factory()->for($day)->count($games - 1)->create([
        'first_half_kills' => 0, 'second_half_kills' => 0, 'first_half_deaths' => 0, 'second_half_deaths' => 0,
    ]);

    return $day;
}

beforeEach(function () {
    $this->travelTo('2026-12-30 12:00:00');
    $this->user = User::factory()->create();
    $this->fieldA = Field::factory()->create(['name' => 'フィールドA']);
    $this->fieldB = Field::factory()->create(['name' => 'フィールドB']);
    $this->page = fn () => Livewire::actingAs($this->user)->test('pages::statistics');
});

test('記録が無くても表示できる', function (string $tab) {
    ($this->page)()->set('tab', $tab)->assertOk()->assertSee('まだ記録がありません');
})->with(['history', 'fields']);

test('通算と戦績履歴は、自分の記録だけを新しい順に出す', function () {
    recordDay($this->user, $this->fieldA, '2026-11-01', 3, 2);
    recordDay($this->user, $this->fieldB, '2026-12-20', 8, 4, games: 3);
    recordDay(User::factory()->create(), Field::factory()->create(['name' => 'ほかの人のフィールド']), '2026-12-25', 98765, 1);

    ($this->page)()
        ->assertSeeInOrder(['通算K/D比', '1.83', '総キル', '11', '総ゲーム数', '4戦'])
        ->assertSeeInOrder(['2026/12/20', 'フィールドB', '3戦', '8K/4D', '2.00', '2026/11/01', 'フィールドA', '1戦', '3K/2D', '1.50'])
        ->assertDontSee('ほかの人のフィールド')->assertDontSee('98,7');
});

test('グラフは、選んだ期間の記録だけを古い順に並べる', function (string $period, array $dates) {
    foreach (['2026-08-01', '2026-09-30', '2026-11-29', '2026-11-30', '2026-12-30'] as $date) {
        recordDay($this->user, $this->fieldA, $date, 3, 2);
    }

    expect(($this->page)()->set('period', $period)->instance()->chartPoints->pluck('label')->all())->toBe($dates);
})->with([
    '1ヶ月' => ['1', ['11/30', '12/30']],
    '3ヶ月' => ['3', ['9/30', '11/29', '11/30', '12/30']],
    '全期間' => ['all', ['8/1', '9/30', '11/29', '11/30', '12/30']],
    '知らない値は3ヶ月と同じ' => ['x', ['9/30', '11/29', '11/30', '12/30']],
]);

test('グラフは、同じ日に2つのフィールドへ行った記録を1つの点にまとめる', function () {
    recordDay($this->user, $this->fieldA, '2026-12-20', 6, 1);
    recordDay($this->user, $this->fieldB, '2026-12-20', 0, 3);

    $points = ($this->page)()->instance()->chartPoints;

    expect($points)->toHaveCount(1)->and($points[0]['text'])->toBe('1.50');
});

test('コメントだけの日は、グラフとフィールド別には入れず、履歴ではK/D比を出さない', function () {
    BattleDay::factory()->for($this->user)->for($this->fieldA)->create(['played_on' => '2026-12-20', 'comment' => '雨で中止']);

    $page = ($this->page)()->assertSeeInOrder(['2026/12/20', '0戦', '—'])->assertSee('この期間の記録がありません');

    expect($page->instance()->fieldStats)->toBeEmpty();
});

test('フィールド別は、フィールドごとに合計してK/D比の高い順に出す', function () {
    recordDay($this->user, $this->fieldA, '2026-12-01', 3, 2);
    recordDay($this->user, $this->fieldA, '2026-12-08', 1, 2);
    recordDay($this->user, $this->fieldB, '2026-12-15', 12, 1);

    $this->actingAs($this->user)->get(route('statistics', ['tab' => 'fields']))
        ->assertSeeInOrder(['フィールドB', '1戦', '12K', '1D', '12.00', 'フィールドA', '2戦', '4K', '4D', '1.00']);
});
