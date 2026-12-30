<x-layouts::auth title="パスワードの確認">
    <p class="mb-5 text-sm text-zinc-600">続けるには、パスワードを入力してください</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-5">
        @csrf
        <flux:input name="password" type="password" label="パスワード" required autofocus autocomplete="current-password" viewable />

        <flux:button type="submit" variant="primary" class="h-12! w-full">確認する</flux:button>
    </form>
</x-layouts::auth>
