<?php

use App\Enums\InquiryCategory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('お問い合わせ')] #[Layout('layouts::app', ['back' => 'settings'])] class extends Component {
    public string $category = 'bug';

    public string $body = '';

    #[Locked]
    public bool $sent = false;

    public function send(): void
    {
        $this->authorize('write');

        $validated = $this->validate([
            'category' => ['required', Rule::enum(InquiryCategory::class)],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        // いたずらや連打で大量に送られないように、1時間に5件までにする
        $key = 'inquiry:'.Auth::id();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('body', '短い間にたくさん送られたため、受け付けを止めています。1時間ほどおいてからお試しください。');

            return;
        }

        RateLimiter::hit($key, 3600);

        // 端末とブラウザの情報は、不具合を再現する手がかりとして自動で記録する
        Auth::user()->inquiries()->create([
            ...$validated,
            'user_agent' => Str::limit((string) request()->userAgent(), 1000, ''),
        ]);

        $this->reset('category', 'body');
        $this->sent = true;
    }
}; ?>

<div>
    <h1 class="mb-5 text-xl font-bold max-md:sr-only">お問い合わせ</h1>

    @if ($sent)
        <div role="status" class="rounded-xl border border-zinc-300 bg-zinc-50 px-5 py-8 text-center">
            <p class="font-bold">送信しました</p>
            <p class="mt-2 text-sm text-zinc-600">お問い合わせありがとうございます。内容は今後の改善に使います。</p>
        </div>
        <flux:button :href="route('settings')" wire:navigate class="mt-5 h-12! w-full">設定に戻る</flux:button>
    @else
        <form wire:submit="send" class="space-y-5">
            <fieldset>
                <legend class="mb-2 text-sm font-medium">種別</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (App\Enums\InquiryCategory::cases() as $item)
                        <label class="cursor-pointer rounded-md border border-zinc-400 py-2.5 text-center text-sm has-checked:border-accent has-checked:bg-accent has-checked:font-bold has-checked:text-white has-focus-visible:ring-2 has-focus-visible:ring-accent has-focus-visible:ring-offset-2">
                            <input type="radio" wire:model="category" name="category" value="{{ $item->value }}" class="sr-only">
                            {{ $item->label() }}
                        </label>
                    @endforeach
                </div>
                <flux:error name="category" />
            </fieldset>

            <flux:textarea wire:model="body" label="内容" placeholder="お問い合わせ内容を入力してください" rows="6" maxlength="2000" required />
            <p class="text-xs text-zinc-500">送信すると、お使いの端末とブラウザの情報も一緒に記録します。</p>

            <flux:button type="submit" variant="primary" class="h-12! w-full">送信する</flux:button>
        </form>
    @endif
</div>
