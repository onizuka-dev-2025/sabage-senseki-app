<x-layouts::auth title="パスワード再設定" back>
    <p class="mb-5 text-sm text-zinc-600">登録したメールアドレスを入力してください</p>

    @if (session('status'))
        <p role="status" class="mb-5 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <flux:input name="email" type="email" label="メールアドレス" :value="old('email')" placeholder="example@email.com" required autofocus autocomplete="email" />

        <flux:button type="submit" variant="primary" class="h-12! w-full">再設定メールを送る</flux:button>
    </form>

    <p class="mt-8 text-center text-sm">
        <a href="{{ route('login') }}" wire:navigate class="underline">ログインに戻る</a>
    </p>
</x-layouts::auth>
