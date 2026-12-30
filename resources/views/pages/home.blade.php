<?php

use App\Models\Game;
use App\Support\KdRatio;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    /**
     * 通算の合計は、1件ずつ読み込まずにデータベースで計算する。
     *
     * @return array{kills: int, deaths: int, kd: string, games: int}
     */
    #[Computed]
    public function summary(): array
    {
        $total = Auth::user()->games()->toBase()->selectRaw(
            'COUNT(*) AS games,
            COALESCE(SUM(first_half_kills + second_half_kills), 0) AS kills,
            COALESCE(SUM(first_half_deaths + second_half_deaths), 0) AS deaths'
        )->first();

        return [
            'kills' => (int) $total->kills,
            'deaths' => (int) $total->deaths,
            'kd' => KdRatio::format((int) $total->kills, (int) $total->deaths),
            'games' => (int) $total->games,
        ];
    }

    #[Computed]
    public function latestGame(): ?Game
    {
        return Auth::user()->games()
            ->with('battleDay.field')
            ->orderByDesc('battle_days.played_on')
            ->orderByDesc('games.id')
            ->first();
    }

    /**
     * 最近のゲームが、その日の何ゲーム目か。
     */
    #[Computed]
    public function latestGameNumber(): int
    {
        return $this->latestGame->battleDay->games()->where('id', '<=', $this->latestGame->id)->count();
    }
}; ?>

<div>
    <h1 class="text-xl font-bold">こんにちは、{{ auth()->user()->nickname }}さん</h1>
    <p class="mt-1 text-sm text-zinc-500">今日も安全第一でゲームを楽しみましょう！</p>

    <section class="mt-6">
        <h2 class="mb-2 text-sm font-bold text-zinc-600">通算戦績サマリー</h2>
        <dl class="grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ([
                '通算キル' => number_format($this->summary['kills']),
                '通算デス' => number_format($this->summary['deaths']),
                'K/D比' => $this->summary['kd'],
                '総ゲーム数' => number_format($this->summary['games']).'戦',
            ] as $label => $value)
                <div class="rounded-lg border border-zinc-300 bg-zinc-50 px-4 py-3">
                    <dt class="text-xs text-zinc-500">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <flux:button :href="route('record')" wire:navigate variant="primary" class="mt-6 h-12! w-full">戦績を記録する</flux:button>

    <section class="mt-8">
        <h2 class="mb-2 text-sm font-bold text-zinc-600">最近のゲーム</h2>

        @if ($this->latestGame)
            <div class="rounded-xl border border-zinc-300 px-4 py-3">
                <div class="gap-3 border-b border-zinc-200 pb-2.5 md:flex md:items-center md:justify-between">
                    <p class="flex min-w-0 gap-1.5 font-bold">
                        <flux:icon name="map-pin" class="mt-1 size-4 shrink-0" />
                        <span>{{ $this->latestGame->battleDay->field->name }}</span>
                    </p>
                    <p class="shrink-0 text-xs text-zinc-500 max-md:mt-1">
                        {{ $this->latestGame->battleDay->played_on->format('Y/m/d') }}（{{ $this->latestGameNumber }}ゲーム目）
                    </p>
                </div>
                <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-2 pt-2.5">
                    <dl class="flex gap-5">
                        <div>
                            <dt class="text-xs text-zinc-500">K/D比</dt>
                            <dd class="font-bold tabular-nums">{{ $this->latestGame->kdRatio() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-500">キル / デス</dt>
                            <dd class="font-bold tabular-nums">{{ $this->latestGame->kills() }}K / {{ $this->latestGame->deaths() }}D</dd>
                        </div>
                    </dl>
                    <p class="text-sm">{{ $this->latestGame->resultLabel() }}</p>
                </div>
            </div>
        @else
            <p class="rounded-xl border border-dashed border-zinc-300 px-4 py-8 text-center text-sm text-zinc-500">
                まだ記録がありません。最初のゲームを記録してみましょう。
            </p>
        @endif
    </section>
</div>
