<x-layouts::auth title="新規登録" back>
    <div class="mb-6">
        <h1 class="text-xl font-bold">アカウント新規作成</h1>
        <p class="mt-1 text-sm text-zinc-500">情報を入力してサバゲー記録を始めましょう。</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
        @csrf
        <flux:input name="nickname" label="ニックネーム" :value="old('nickname')" placeholder="例：亮太" maxlength="50" required autofocus autocomplete="nickname" />
        <flux:input name="email" type="email" label="メールアドレス" :value="old('email')" placeholder="example@email.com" required autocomplete="email" />
        <flux:input name="password" type="password" label="パスワード" placeholder="8文字以上の英数字" required autocomplete="new-password" viewable />
        <flux:input name="password_confirmation" type="password" label="パスワード（確認）" placeholder="パスワードを再入力" required autocomplete="new-password" viewable />

        <p class="text-xs text-zinc-500">
            登録すると、<a href="{{ route('terms') }}" class="underline">利用規約・プライバシーポリシー</a>に同意したことになります。
        </p>

        <flux:button type="submit" variant="primary" class="h-12! w-full">登録する</flux:button>
    </form>

    <p class="mt-8 text-center text-sm">
        <a href="{{ route('login') }}" wire:navigate class="underline">ログインはこちら</a>
    </p>
</x-layouts::auth>
