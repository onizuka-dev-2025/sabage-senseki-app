<?php

use App\Models\BattleDay;
use App\Models\Field;
use App\Models\User;
use Illuminate\Support\MessageBag;
use Livewire\Livewire;

/**
 * エラーの文が日本語で、項目名も日本語になっているか。
 * 訳し忘れると「The game.first_half_kills field ...」や「validation.integer」のように英字が残る。
 */
function expectJapaneseErrors(MessageBag $errors): void
{
    expect($errors->all())->not->toBeEmpty();

    foreach ($errors->all() as $message) {
        expect($message)->not->toMatch('/[a-z_]{3,}/');
    }
}

test('戦績の記録で、おかしな入力は日本語のエラーになり、何も保存されない', function (array $input) {
    $user = User::factory()->create();
    $page = Livewire::actingAs($user)->test('pages::record')
        ->set('fieldId', (string) Field::factory()->create()->id);

    foreach ($input as $property => $value) {
        $page->set($property, $value);
    }

    $page->call('saveGame');

    expectJapaneseErrors($page->errors());
    $page->assertSee($page->errors()->first());
    expect(BattleDay::count())->toBe(0);
})->with([
    'キルが文字' => [['game.first_half_kills' => 'abc']],
    'キルが空' => [['game.first_half_kills' => '']],
    'キルが小数' => [['game.second_half_kills' => 1.5]],
    'デスがマイナス' => [['game.second_half_deaths' => -1]],
    'デスが1000' => [['game.first_half_deaths' => 1000]],
    '勝敗が空' => [['game.first_half_result' => '']],
    'ゲームの項目が全部無い' => [['game' => []]],
    '日付が空' => [['playedOn' => '']],
    '日付がおかしい' => [['playedOn' => '2026-02-30']],
    '未来の日付' => [['playedOn' => '2999-01-01']],
    'フィールドが空' => [['fieldId' => '']],
    '無いフィールド' => [['fieldId' => '999999']],
]);

test('長すぎるコメントは日本語のエラーになる', function () {
    $page = Livewire::actingAs(User::factory()->create())->test('pages::record')
        ->set('fieldId', (string) Field::factory()->create()->id)
        ->set('comment', str_repeat('あ', 2001))->call('saveComment');

    expectJapaneseErrors($page->errors());
    $page->assertSee($page->errors()->first());
    expect(BattleDay::count())->toBe(0);
});

test('設定の画面で、おかしな入力は日本語のエラーになる', function (string $page, string $method, array $input) {
    User::factory()->create(['email' => 'used@example.com']);
    $page = Livewire::actingAs(User::factory()->create())->test($page);

    foreach ($input as $property => $value) {
        $page->set($property, $value);
    }

    $page->call($method);

    expectJapaneseErrors($page->errors());
    $page->assertSee($page->errors()->first());
})->with([
    'ニックネームが空' => ['pages::settings.account', 'save', ['nickname' => '']],
    'ニックネームが長い' => ['pages::settings.account', 'save', ['nickname' => str_repeat('あ', 51)]],
    'メールの形がおかしい' => ['pages::settings.account', 'save', ['email' => 'あいう']],
    '使われているメール' => ['pages::settings.account', 'save', ['email' => 'used@example.com']],
    'パスワードが全部空' => ['pages::settings.password', 'save', []],
    '新しいパスワードが短い' => ['pages::settings.password', 'save', ['current_password' => 'password', 'password' => 'a1', 'password_confirmation' => 'a1']],
    '確認が違う' => ['pages::settings.password', 'save', ['current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass124']],
    'お問い合わせが空' => ['pages::settings.contact', 'send', []],
    'お問い合わせが長い' => ['pages::settings.contact', 'send', ['body' => str_repeat('あ', 2001)]],
    '種別がおかしい' => ['pages::settings.contact', 'send', ['category' => 'spam', 'body' => '本文']],
]);

test('新規登録とログインのエラーが、日本語で画面に出る', function (string $page, array $input, array $messages) {
    $response = $this->followingRedirects()->from(route($page))->post(route("{$page}.store"), $input)->assertOk();

    foreach ($messages as $message) {
        $response->assertSee($message);
    }

    $this->assertGuest();
})->with([
    '登録：全部空' => ['register', [], ['ニックネームを入力してください。', 'メールアドレスを入力してください。', 'パスワードを入力してください。']],
    '登録：パスワードが英字だけ' => [
        'register',
        ['nickname' => 'テスト', 'email' => 'a@example.com', 'password' => 'password', 'password_confirmation' => 'password'],
        ['パスワードには数字を1文字以上入れてください。'],
    ],
    'ログイン：全部空' => ['login', [], ['メールアドレスを入力してください。', 'パスワードを入力してください。']],
    'ログイン：違うパスワード' => ['login', ['email' => 'a@example.com', 'password' => 'wrong'], ['メールアドレスかパスワードが違います。']],
]);
