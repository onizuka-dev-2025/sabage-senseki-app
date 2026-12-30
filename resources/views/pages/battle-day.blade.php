<?php

use App\Models\BattleDay;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('ゲーム詳細')] #[Layout('layouts::app', ['back' => 'statistics'])] class extends Component {
    #[Locked]
    public BattleDay $battleDay;

    public function mount(BattleDay $battleDay): void
    {
        // ほかの人の記録は、あるかどうかも分からないように 404 にする
        abort_unless($battleDay->user_id === Auth::id(), 404);

        $this->battleDay = $battleDay;
    }

    /**
     * その日の記録を削除する。ゲームは外部キーの ON DELETE CASCADE で一緒に消える。
     */
    public function delete(): void
    {
        $this->authorize('write');
        abort_unless($this->battleDay->user_id === Auth::id(), 404);

        $this->battleDay->delete();

        Flux::toast(variant: 'success', text: 'この日の記録を削除しました。');
        $this->redirectRoute('statistics', navigate: true);
    }
}; ?>

@php
    $battleDay->loadMissing('field', 'games');
    $hasGames = $battleDay->games->isNotEmpty();
@endphp

<div>
    <h1 class="text-xl font-bold"><span class="sr-only">ゲーム詳細 </span>{{ $battleDay->played_on->format('Y/m/d') }}</h1>
    <p class="mt-1 text-sm text-zinc-600">{{ $battleDay->field->name }}</p>

    <dl class="mt-4 grid grid-cols-6 gap-2.5 text-center">
        @foreach ([
            ['K/D比', $hasGames ? $battleDay->kdRatio() : '—', 'col-span-3'],
            ['勝率', $battleDay->winRate() === null ? '—' : $battleDay->winRate().'%', 'col-span-3'],
            ['総キル', $battleDay->kills(), 'col-span-2'],
            ['総デス', $battleDay->deaths(), 'col-span-2'],
            ['ゲーム数', $battleDay->games->count(), 'col-span-2'],
        ] as [$label, $value, $span])
            <div class="{{ $span }} rounded-lg border border-zinc-300 bg-zinc-50 py-3">
                <dt class="text-xs text-zinc-500">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-bold tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
    <p class="mt-2 text-xs text-zinc-500">勝率は、前半・後半をそれぞれ1勝負と数えます（引き分けと不明は除く）。</p>

    <section class="mt-7">
        <h2 class="mb-2 font-bold">ゲームごとの内訳</h2>

        <ol class="space-y-3">
            @forelse ($battleDay->games as $game)
                <li class="rounded-lg border border-zinc-300 p-4">
                    <h3 class="mb-2 font-bold">{{ $loop->iteration }}ゲーム目</h3>
                    <div class="grid gap-2 md:grid-cols-2">
                        @foreach ([
                            ['前半', $game->first_half_kills, $game->first_half_deaths, $game->first_half_result],
                            ['後半', $game->second_half_kills, $game->second_half_deaths, $game->second_half_result],
                        ] as [$half, $kills, $deaths, $result])
                            <p class="flex items-baseline gap-4 rounded-md bg-zinc-100 px-3 py-2.5 text-sm tabular-nums">
                                <span class="text-xs text-zinc-500">{{ $half }}</span>
                                <span class="font-bold">{{ $kills }}K / {{ $deaths }}D</span>
                                <span>{{ $result->label() }}</span>
                            </p>
                        @endforeach
                    </div>
                </li>
            @empty
                <li class="rounded-lg border border-dashed border-zinc-300 py-6 text-center text-sm text-zinc-500">ゲームの記録はありません。</li>
            @endforelse
        </ol>
    </section>

    @if ($battleDay->comment)
        <section class="mt-7">
            <h2 class="mb-2 font-bold">この日のコメント</h2>
            <p class="rounded-lg bg-zinc-100 px-4 py-3 text-sm break-words whitespace-pre-line">{{ $battleDay->comment }}</p>
        </section>
    @endif

    @can('write')
        <flux:button
            :href="route('record', ['date' => $battleDay->played_on->format('Y-m-d'), 'field' => $battleDay->field_id])"
            wire:navigate
            variant="primary"
            class="mt-8 h-12! w-full"
        >編集</flux:button>
        <p class="mt-4 text-center">
            <button
                type="button"
                wire:click="delete"
                wire:confirm="この日のゲームとコメントが、まとめて消えます。元に戻せません。削除しますか？"
                class="cursor-pointer px-4 py-2 text-sm text-red-600"
            >この日の記録を削除</button>
        </p>
    @endcan
</div>
