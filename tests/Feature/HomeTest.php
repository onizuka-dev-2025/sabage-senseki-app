<?php

use App\Models\BattleDay;
use App\Models\Game;
use App\Models\User;

test('記録が無いときは、0件の表示になる', function () {
    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertOk()->assertSee('0戦')->assertSee('まだ記録がありません');
});

test('通算の合計は、自分の記録だけで計算する', function () {
    $user = User::factory()->create();
    Game::factory()->for(BattleDay::factory()->for($user))->create([
        'first_half_kills' => 8, 'first_half_deaths' => 3, 'second_half_kills' => 3, 'second_half_deaths' => 3,
    ]);
    Game::factory()->create(['first_half_kills' => 98765]);

    $this->actingAs($user)->get(route('home'))
        ->assertSeeInOrder(['通算キル', '11', '通算デス', '6', 'K/D比', '1.83', '総ゲーム数', '1戦'])
        ->assertDontSee('98,7');
});

test('最近のゲームは、あとから入力した古い日ではなく、いちばん新しい日の最後のゲームになる', function () {
    $user = User::factory()->create();
    $newDay = BattleDay::factory()->for($user)->create(['played_on' => today()]);
    Game::factory()->for($newDay)->count(2)->create();
    $oldDay = BattleDay::factory()->for($user)->create(['played_on' => today()->subMonth()]);
    Game::factory()->for($oldDay)->create();

    $this->actingAs($user)->get(route('home'))
        ->assertSee($newDay->field->name)->assertSee('2ゲーム目')->assertDontSee($oldDay->field->name);
});
