<?php

use App\Models\BattleDay;
use App\Models\Game;
use App\Models\User;
use Livewire\Livewire;

function gameOf(BattleDay $day, array $first, array $second): Game
{
    return Game::factory()->for($day)->create([
        'first_half_kills' => $first[0], 'first_half_deaths' => $first[1], 'first_half_result' => $first[2],
        'second_half_kills' => $second[0], 'second_half_deaths' => $second[1], 'second_half_result' => $second[2],
    ]);
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->day = BattleDay::factory()->for($this->user)->create(['comment' => '落ち着いて動けた', 'played_on' => '2026-02-15']);
});

test('その日の合計・勝率・内訳・コメントを表示する', function () {
    // ワイヤーフレームの見本と同じ数字：勝ち3・負け2・不明1 → 60%
    gameOf($this->day, [2, 1, 'win'], [1, 1, 'unknown']);
    gameOf($this->day, [1, 1, 'lose'], [1, 2, 'lose']);
    gameOf($this->day, [3, 0, 'win'], [3, 1, 'win']);

    $this->actingAs($this->user)->get(route('battle-days.show', $this->day))
        ->assertOk()
        ->assertSeeInOrder(['2026/02/15', $this->day->field->name, 'K/D比', '1.83', '勝率', '60%', '総キル', '11', '総デス', '6', 'ゲーム数', '3'])
        ->assertSeeInOrder(['1ゲーム目', '2K / 1D', '勝ち', '1K / 1D', '不明', '2ゲーム目', '3ゲーム目', '落ち着いて動けた'])
        ->assertSee(e(route('record', ['date' => '2026-02-15', 'field' => $this->day->field_id])), false);
});

test('引き分けと不明だけの日は、勝率を出さない', function () {
    gameOf($this->day, [1, 1, 'draw'], [1, 1, 'unknown']);

    expect($this->day->winRate())->toBeNull();
});

test('ほかの人の記録は見られない', function () {
    $this->actingAs(User::factory()->create())->get(route('battle-days.show', $this->day))->assertNotFound();
});

test('削除すると、その日のゲームとコメントだけがまとめて消える', function () {
    Game::factory()->for($this->day)->count(3)->create();
    $other = Game::factory()->for(BattleDay::factory()->for($this->user))->create();

    Livewire::actingAs($this->user)->test('pages::battle-day', ['battleDay' => $this->day])
        ->call('delete')->assertRedirect(route('statistics'));

    expect(BattleDay::pluck('id')->all())->toBe([$other->battle_day_id])
        ->and(Game::pluck('id')->all())->toBe([$other->id]);
});

test('ゲストには編集と削除が出ず、処理を直接呼んでも削除できない', function () {
    $guest = User::factory()->guest()->create();
    $day = BattleDay::factory()->for($guest)->create();

    Livewire::actingAs($guest)->test('pages::battle-day', ['battleDay' => $day])
        ->assertDontSee('この日の記録を削除')
        ->call('delete')->assertForbidden();

    expect($day->fresh())->not->toBeNull();
});
