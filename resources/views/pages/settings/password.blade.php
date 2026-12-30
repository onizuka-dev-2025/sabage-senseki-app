<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('パスワード変更')] #[Layout('layouts::app', ['back' => 'settings'])] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function save(): void
    {
        $this->authorize('write');

        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            // 入力したパスワードを画面に残さない
            $this->reset();

            throw $e;
        }

        Auth::user()->update(['password' => $validated['password']]);

        $this->reset();
        Flux::toast(variant: 'success', text: 'パスワードを変更しました。');
    }
}; ?>

<div>
    <h1 class="mb-5 text-xl font-bold max-md:sr-only">パスワード変更</h1>

    <form wire:submit="save" class="space-y-5">
        <flux:input wire:model="current_password" type="password" label="現在のパスワード" required autocomplete="current-password" viewable />
        <flux:input wire:model="password" type="password" label="新しいパスワード" placeholder="8文字以上の英数字" required autocomplete="new-password" viewable />
        <flux:input wire:model="password_confirmation" type="password" label="新しいパスワード（確認）" placeholder="もう一度入力" required autocomplete="new-password" viewable />
        <flux:button type="submit" variant="primary" class="h-12! w-full">パスワードを変更する</flux:button>
    </form>
</div>
