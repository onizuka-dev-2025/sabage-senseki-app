<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('ログインしていない人は、どの画面もログイン画面へ送られる', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['home', 'record', 'statistics', 'fields', 'settings']);

test('認証の画面が表示できる', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['login', 'register', 'password.request']);

test('ニックネーム・メールアドレス・パスワードで新規登録できる', function () {
    $this->post(route('register.store'), [
        'nickname' => 'テスト太郎',
        'email' => 'new@example.com',
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ])->assertSessionHasNoErrors()->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', ['nickname' => 'テスト太郎', 'email' => 'new@example.com', 'role' => 'general']);
});

test('新規登録で role を送っても、管理者やゲストにはなれない', function (string $role) {
    $this->post(route('register.store'), [
        'nickname' => 'テスト', 'email' => 'new@example.com', 'role' => $role,
        'password' => 'password1', 'password_confirmation' => 'password1',
    ]);

    expect(User::query()->firstWhere('email', 'new@example.com')->role)->toBe(UserRole::General);
})->with(['admin', 'guest']);

test('登録できない入力はエラーになる', function (array $input, string $field) {
    User::factory()->create(['email' => 'used@example.com']);

    $this->post(route('register.store'), [
        'nickname' => 'テスト', 'email' => 'new@example.com',
        'password' => 'password1', 'password_confirmation' => 'password1',
        ...$input,
    ])->assertSessionHasErrors($field);

    $this->assertGuest();
})->with([
    'ニックネームが空' => [['nickname' => ''], 'nickname'],
    'ニックネームが51文字' => [['nickname' => str_repeat('あ', 51)], 'nickname'],
    '登録済みのメールアドレス' => [['email' => 'used@example.com'], 'email'],
    'パスワードが7文字' => [['password' => 'passwd1', 'password_confirmation' => 'passwd1'], 'password'],
    'パスワードに数字が無い' => [['password' => 'password', 'password_confirmation' => 'password'], 'password'],
    '確認のパスワードが違う' => [['password_confirmation' => 'password2'], 'password'],
]);

test('正しいパスワードでだけログインできる', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('home', absolute: false));
    $this->assertAuthenticatedAs($user);
});

test('ログアウトできる', function () {
    $this->actingAs(User::factory()->create())->post(route('logout'));

    $this->assertGuest();
});

test('再設定メールのリンクから、新しいパスワードを設定できる', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee($user->email);

        $this->post(route('password.update'), [
            'token' => $notification->token, 'email' => $user->email,
            'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login', absolute: false));

        return true;
    });

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'newpass123']);
    $this->assertAuthenticatedAs($user);
});
