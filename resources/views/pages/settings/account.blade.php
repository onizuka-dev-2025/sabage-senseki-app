<?php

use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('アカウント情報の変更')] #[Layout('layouts::app', ['back' => 'settings'])] class extends Component {
    use ProfileValidationRules;

    public string $nickname = '';

    public string $email = '';

    public function mount(): void
    {
        $this->nickname = Auth::user()->nickname;
        $this->email = Auth::user()->email;
    }

    public function save(): void
    {
        $this->authorize('write');

        // ログインのときと同じく、小文字にそろえる
        $this->email = Str::lower(trim($this->email));

        Auth::user()->update($this->validate($this->profileRules(Auth::id())));

        Flux::toast(variant: 'success', text: 'アカウント情報を変更しました。');
    }
}; ?>

<div>
    <h1 class="mb-5 text-xl font-bold max-md:sr-only">アカウント情報の変更</h1>

    <form wire:submit="save" class="space-y-5">
        <flux:input wire:model="nickname" label="ニックネーム" maxlength="50" required autocomplete="nickname" />
        <flux:input wire:model="email" type="email" label="メールアドレス" required autocomplete="email" />
        <flux:button type="submit" variant="primary" class="h-12! w-full">保存する</flux:button>
    </form>
</div>
