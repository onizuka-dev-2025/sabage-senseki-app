<?php

use App\Models\BattleDay;
use App\Models\Field;
use App\Models\Game;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

test('ゲストログインすると、見本の戦績が見える', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post(route('guest-login'))->assertRedirect(route('home'));

    expect(auth()->user()->isGuest())->toBeTrue();
    $this->get(route('home'))->assertSee('ゲストログイン中です')->assertSee('LAGGOON CITY RE:2')->assertSee('3ゲーム目');
    Livewire::test('pages::record')->assertSet('comment', '3ゲーム目は落ち着いて動けた。')->assertSee('3ゲーム目');
});

test('ゲスト用アカウントが無いときは、エラーを表示する', function () {
    $this->from(route('login'))->post(route('guest-login'))->assertRedirect(route('login'))->assertSessionHasErrors('guest');
});

test('シーダーを2回実行しても、見本の戦績は増えない', function () {
    $this->seed(DatabaseSeeder::class);
    $before = [User::count(), Field::count(), BattleDay::count(), Game::count()];
    $this->seed(DatabaseSeeder::class);

    expect([User::count(), Field::count(), BattleDay::count(), Game::count()])->toBe($before);
});

test('ゲストは、画面を通さずに処理を呼んでも記録を変更できない', function (string $method, bool $needsGame) {
    $guest = User::factory()->guest()->create();
    $game = Game::factory()->for(BattleDay::factory()->for($guest))->create(['first_half_kills' => 5]);

    Livewire::actingAs($guest)->test('pages::record')
        ->set('comment', '書きかえ')
        ->call($method, ...($needsGame ? [$game->id] : []))
        ->assertForbidden();

    expect(Game::count())->toBe(1)
        ->and($game->fresh()->first_half_kills)->toBe(5)
        ->and($game->battleDay->fresh()->comment)->toBeNull();
})->with([
    'ゲームの保存' => ['saveGame', false],
    'ゲームの編集' => ['editGame', true],
    'ゲームの削除' => ['deleteGame', true],
    'コメントの保存' => ['saveComment', false],
]);

test('ゲスト用アカウントのパスワードは再設定できない', function () {
    $guest = User::factory()->guest()->create();
    $before = $guest->password;

    $this->post(route('password.update'), [
        'token' => Password::createToken($guest), 'email' => $guest->email,
        'password' => 'newpass123', 'password_confirmation' => 'newpass123',
    ])->assertForbidden();

    expect($guest->fresh()->password)->toBe($before);
});
