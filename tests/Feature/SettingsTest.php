<?php

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'me@example.com']);
});

test('設定の各画面を開ける', function (string $route) {
    $this->actingAs($this->user)->get(route($route))->assertOk();
})->with(['settings', 'settings.account', 'settings.password', 'settings.contact', 'terms']);

test('利用規約は、登録する前でも読める', function () {
    $this->get(route('terms'))->assertOk()->assertSee('プライバシーポリシー');
    $this->get(route('register'))->assertSee(route('terms'));
});

test('ニックネームとメールアドレスを変更できる', function () {
    Livewire::actingAs($this->user)->test('pages::settings.account')
        ->assertSet('email', 'me@example.com')
        ->set('nickname', '新しい名前')->set('email', 'New@Example.com')->call('save')->assertHasNoErrors();

    expect($this->user->fresh())->nickname->toBe('新しい名前')->email->toBe('new@example.com');
});

test('ほかの人が使っているメールアドレスには変更できない', function () {
    User::factory()->create(['email' => 'used@example.com']);

    Livewire::actingAs($this->user)->test('pages::settings.account')
        ->set('email', 'Used@example.com')->call('save')->assertHasErrors('email');
});

test('現在のパスワードが合っているときだけ、パスワードを変更できる', function () {
    $page = Livewire::actingAs($this->user)->test('pages::settings.password')
        ->set('current_password', 'wrong')->set('password', 'newpass123')->set('password_confirmation', 'newpass123')
        ->call('save')->assertHasErrors('current_password')->assertSet('password', '');

    expect(Hash::check('password', $this->user->fresh()->password))->toBeTrue();

    $page->set('current_password', 'password')->set('password', 'newpass123')->set('password_confirmation', 'newpass123')
        ->call('save')->assertHasNoErrors();

    expect(Hash::check('newpass123', $this->user->fresh()->password))->toBeTrue();
});

test('お問い合わせを送ると、種別・本文・端末の情報が未対応として保存される', function () {
    Livewire::actingAs($this->user)->test('pages::settings.contact')
        ->set('category', 'request')->set('body', '機能を足してほしい')->call('send')
        ->assertHasNoErrors()->assertSee('送信しました');

    // 「Symfony」は、テスト用のブラウザが名乗る名前
    $this->assertDatabaseHas('inquiries', [
        'user_id' => $this->user->id, 'category' => 'request', 'body' => '機能を足してほしい',
        'user_agent' => 'Symfony', 'status' => 'open',
    ]);
});

test('お問い合わせは、空では送れず、1時間に5件までにする', function () {
    Livewire::actingAs($this->user)->test('pages::settings.contact')->call('send')->assertHasErrors('body');

    foreach (range(1, 6) as $i) {
        $page = Livewire::actingAs($this->user)->test('pages::settings.contact')->set('body', "{$i}件目")->call('send');
    }

    $page->assertHasErrors('body');
    expect(Inquiry::count())->toBe(5);
});

test('ゲストには使えない項目を出さず、画面も処理も拒否する', function (string $route, string $method) {
    $guest = User::factory()->guest()->create();

    $this->actingAs($guest)->get(route('settings'))->assertOk()->assertDontSee(route($route))->assertSee(route('terms'));
    $this->get(route($route))->assertForbidden();
    Livewire::actingAs($guest)->test("pages::{$route}")->call($method)->assertForbidden();
})->with([['settings.account', 'save'], ['settings.password', 'save'], ['settings.contact', 'send']]);
