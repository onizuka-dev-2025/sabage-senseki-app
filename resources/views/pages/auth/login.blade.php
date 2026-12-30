<x-layouts::auth title="ログイン" :heading="config('app.name')">
    <div class="mb-8 text-center">
        <h1 class="text-2xl font-bold">{{ config('app.name') }}</h1>
        <p class="mt-1 text-sm text-zinc-500">戦績とフィールド情報を一元管理</p>
    </div>

    @if (session('status'))
        <p role="status" class="mb-5 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf
        {{-- 次からログインを省けるよう、ログイン状態を保つ --}}
        <input type="hidden" name="remember" value="1">

        <flux:input name="email" type="email" label="メールアドレス" :value="old('email')" placeholder="example@email.com" required autofocus autocomplete="email" />
        <flux:input name="password" type="password" label="パスワード" placeholder="パスワードを入力" required autocomplete="current-password" viewable />

        <flux:button type="submit" variant="primary" class="h-12! w-full">ログイン</flux:button>
    </form>

    <form method="POST" action="{{ route('guest-login') }}" class="mt-3">
        @csrf
        <flux:button type="submit" class="h-12! w-full">ゲストログイン</flux:button>
        <p class="mt-2 text-center text-xs text-zinc-500">お試し用（見るだけ）</p>
        <flux:error name="guest" />
    </form>

    <div class="mt-8 flex flex-col items-center gap-3 text-sm">
        <a href="{{ route('password.request') }}" wire:navigate class="underline">パスワードを忘れた方はこちら</a>
        <a href="{{ route('register') }}" wire:navigate class="underline">新規登録はこちら</a>
    </div>
</x-layouts::auth>
