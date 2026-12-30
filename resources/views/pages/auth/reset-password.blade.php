<x-layouts::auth title="新しいパスワードの設定">
    <p class="mb-5 text-sm text-zinc-600">新しいパスワードを入力してください</p>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">
        <input type="hidden" name="email" value="{{ request('email') }}">
        <flux:error name="email" />

        <flux:input name="password" type="password" label="新しいパスワード" placeholder="8文字以上の英数字" required autofocus autocomplete="new-password" viewable />
        <flux:input name="password_confirmation" type="password" label="新しいパスワード（確認）" placeholder="もう一度入力" required autocomplete="new-password" viewable />

        <flux:button type="submit" variant="primary" class="h-12! w-full">パスワードを変更する</flux:button>
    </form>
</x-layouts::auth>
