<?php

use App\Enums\GameResult;
use App\Models\BattleDay;
use App\Models\Field;
use App\Models\Game;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->field = Field::factory()->create();
    $this->page = Livewire::actingAs($this->user)->test('pages::record')->set('fieldId', (string) $this->field->id);
});

test('同じ日・同じフィールドのゲームは、1日ぶんの記録にまとまる', function () {
    $this->page
        ->set('game.first_half_kills', 3)->set('game.second_half_deaths', 2)->set('game.first_half_result', 'win')
        ->call('saveGame')->assertHasNoErrors()
        ->assertSet('game.first_half_kills', 0)
        ->assertSee('1ゲーム目')->assertSee('3K / 2D')->assertSee('前半 勝ち・後半 不明')
        ->call('saveGame')->assertHasNoErrors()->assertSee('2ゲーム目');

    expect(BattleDay::count())->toBe(1)
        ->and(BattleDay::sole()->user_id)->toBe($this->user->id)
        ->and(BattleDay::sole()->played_on->isToday())->toBeTrue()
        ->and(Game::count())->toBe(2);
});

test('保存できない入力はエラーになり、何も保存されない', function (string $property, mixed $value) {
    $this->page->set($property, $value)->call('saveGame')->assertHasErrors($property);

    expect(BattleDay::count())->toBe(0);
})->with([
    'キルがマイナス' => ['game.first_half_kills', -1],
    'キルが1000' => ['game.first_half_kills', 1000],
    '勝敗が4択以外' => ['game.second_half_result', 'victory'],
    '日付が空' => ['playedOn', ''],
    '日付ではない文字' => ['playedOn', '2026-99-99'],
    '未来の日付' => ['playedOn', '2999-01-01'],
    'フィールドを選んでいない' => ['fieldId', ''],
    'フィールドが数字ではない' => ['fieldId', 'abc'],
]);

test('ゲームを編集できる', function () {
    $game = Game::factory()->for(BattleDay::factory()->for($this->user)->for($this->field))->create(['first_half_kills' => 1]);

    $this->page->call('editGame', $game->id)
        ->assertSet('game.first_half_kills', 1)->assertSee('1ゲーム目を編集')
        ->set('game.first_half_kills', 4)->set('game.first_half_result', 'draw')
        ->call('saveGame')->assertHasNoErrors()->assertSet('editingGameId', null);

    expect(Game::count())->toBe(1)
        ->and($game->fresh()->first_half_kills)->toBe(4)
        ->and($game->fresh()->first_half_result)->toBe(GameResult::Draw);
});

test('最後のゲームを削除すると、コメントが無い日の記録も消える', function () {
    $game = Game::factory()->for(BattleDay::factory()->for($this->user)->for($this->field))->create();

    $this->page->call('deleteGame', $game->id);

    expect(Game::count())->toBe(0)->and(BattleDay::count())->toBe(0);
});

test('コメントがある日の記録は、ゲームを全部消しても残る', function () {
    $day = BattleDay::factory()->for($this->user)->for($this->field)->create(['comment' => 'メモ']);
    $game = Game::factory()->for($day)->create();

    $this->page->call('deleteGame', $game->id);

    expect($day->fresh()->comment)->toBe('メモ');
});

test('ほかの人のゲームは編集も削除もできない', function (string $method) {
    $game = Game::factory()->create();

    $this->page->call($method, $game->id)->assertNotFound();

    expect($game->fresh())->not->toBeNull();
})->with(['editGame', 'deleteGame']);

test('コメントは1日・1フィールドにつき1つで、上書きされる', function () {
    $this->page->set('comment', '1回目')->call('saveComment')->assertHasNoErrors()
        ->set('comment', '2回目')->call('saveComment');

    expect(BattleDay::sole()->comment)->toBe('2回目');
});

test('空のコメントを保存しても、空の記録は作らない', function () {
    $this->page->set('comment', '  ')->call('saveComment')->assertHasNoErrors();

    expect(BattleDay::count())->toBe(0);
});

test('日付を変えると、その日の記録に切り替わる', function () {
    $day = BattleDay::factory()->for($this->user)->for($this->field)->create(['played_on' => today()->subWeek(), 'comment' => '先週のコメント']);
    Game::factory()->for($day)->create();

    $this->page->assertSee('まだゲームがありません')
        ->set('playedOn', today()->subWeek()->format('Y-m-d'))
        ->assertSet('comment', '先週のコメント')->assertSee('1ゲーム目')
        ->set('playedOn', today()->format('Y-m-d'))
        ->assertSet('comment', '');
});

test('非公開のフィールドは選択肢に出ず、送っても保存できない', function () {
    $hidden = Field::factory()->unpublished()->create();

    $this->page->assertDontSee($hidden->name)
        ->set('fieldId', (string) $hidden->id)->call('saveGame')->assertHasErrors('fieldId');
});

test('あとから非公開になったフィールドでも、すでにある記録は直せる', function () {
    $game = Game::factory()->for(BattleDay::factory()->for($this->user)->for($this->field))->create();
    $this->field->update(['is_published' => false]);

    $this->page->call('editGame', $game->id)->set('game.first_half_kills', 9)->call('saveGame')->assertHasNoErrors();

    expect($game->fresh()->first_half_kills)->toBe(9);
});
