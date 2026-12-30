<?php

use App\Models\BattleDay;
use App\Support\KdRatio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('統計')] class extends Component {
    /** 「history」戦績履歴 ／「fields」フィールド別K/D比 */
    #[Url]
    public string $tab = 'history';

    /** グラフの期間：「1」1ヶ月 ／「3」3ヶ月 ／「all」全期間 */
    #[Url]
    public string $period = '3';

    /**
     * @return array{games: int, kills: int, deaths: int, kd: string}
     */
    #[Computed]
    public function summary(): array
    {
        return Auth::user()->battleTotals();
    }

    /**
     * 1日ぶんを1行とした戦績履歴（新しい順）。
     *
     * @return Collection<int, BattleDay>
     */
    #[Computed]
    public function days(): Collection
    {
        return Auth::user()->battleDays()
            ->with('field')
            ->withCount('games')
            ->withSum('games as total_kills', DB::raw('first_half_kills + second_half_kills'))
            ->withSum('games as total_deaths', DB::raw('first_half_deaths + second_half_deaths'))
            ->orderByDesc('played_on')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * グラフの点（古い順）。同じ日に2つのフィールドへ行ったときは、1日ぶんに合計する。
     *
     * @return SupportCollection<int, array{date: string, label: string, value: float, text: string}>
     */
    #[Computed]
    public function chartPoints(): SupportCollection
    {
        $from = match ($this->period) {
            '1' => today()->subMonthNoOverflow(),
            'all' => null,
            default => today()->subMonthsNoOverflow(3),
        };

        $byDate = $this->days
            ->where('games_count', '>', 0)
            ->when($from, fn ($days) => $days->filter(fn (BattleDay $day): bool => $day->played_on->gte($from)))
            ->groupBy(fn (BattleDay $day): string => $day->played_on->format('Y-m-d'))
            ->sortKeys();

        $manyYears = $byDate->keys()->map(fn (string $date): string => substr($date, 0, 4))->unique()->count() > 1;

        return $byDate->map(function ($days) use ($manyYears): array {
            $date = $days->first()->played_on;
            $kills = (int) $days->sum('total_kills');
            $deaths = (int) $days->sum('total_deaths');

            return [
                'date' => $date->format('Y/m/d'),
                'label' => $date->format($manyYears ? 'y/n/j' : 'n/j'),
                'value' => round(KdRatio::value($kills, $deaths), 2),
                'text' => KdRatio::format($kills, $deaths),
            ];
        })->values();
    }

    /**
     * フィールドごとの合計（K/D比の高い順）。
     *
     * @return SupportCollection<int, array{id: int, name: string, games: int, kills: int, deaths: int, kd: string}>
     */
    #[Computed]
    public function fieldStats(): SupportCollection
    {
        return $this->days
            ->where('games_count', '>', 0)
            ->groupBy('field_id')
            ->map(function ($days): array {
                $kills = (int) $days->sum('total_kills');
                $deaths = (int) $days->sum('total_deaths');

                return [
                    'id' => $days->first()->field_id,
                    'name' => $days->first()->field->name,
                    'games' => (int) $days->sum('games_count'),
                    'kills' => $kills,
                    'deaths' => $deaths,
                    'kd' => KdRatio::format($kills, $deaths),
                    'sort' => KdRatio::value($kills, $deaths),
                ];
            })
            ->sortByDesc('sort')
            ->values();
    }
}; ?>

<div>
    <h1 class="mb-4 text-xl font-bold max-md:sr-only">統計</h1>

    <div class="mb-5 grid grid-cols-2 border-b border-zinc-300">
        @foreach (['history' => '戦績履歴', 'fields' => 'フィールド別K/D比'] as $key => $label)
            <button
                type="button"
                wire:click="$set('tab', '{{ $key }}')"
                aria-pressed="{{ ($tab === 'fields') === ($key === 'fields') ? 'true' : 'false' }}"
                class="-mb-px cursor-pointer border-b-2 border-transparent py-2.5 text-sm text-zinc-500 aria-pressed:border-accent aria-pressed:font-bold aria-pressed:text-accent"
            >{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'fields')
        <section>
            <h2 class="mb-2 font-bold">フィールド別 K/D比</h2>

            <ul class="divide-y divide-zinc-200 rounded-lg border border-zinc-300 px-4">
                @forelse ($this->fieldStats as $stat)
                    <li wire:key="field-{{ $stat['id'] }}" class="flex items-center justify-between gap-3 py-3">
                        <span class="text-sm font-bold">{{ $stat['name'] }}</span>
                        <span class="flex shrink-0 items-baseline gap-2 text-xs text-zinc-500 tabular-nums">
                            <span>{{ $stat['games'] }}戦</span>
                            <span>{{ $stat['kills'] }}K</span>
                            <span>{{ $stat['deaths'] }}D</span>
                            <span class="w-12 text-right text-base font-bold text-zinc-900">{{ $stat['kd'] }}</span>
                        </span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-zinc-500">まだ記録がありません。</li>
                @endforelse
            </ul>
        </section>
    @else
        <dl class="grid grid-cols-3 gap-2 md:gap-3">
            @foreach ([
                '通算K/D比' => $this->summary['kd'],
                '総キル' => number_format($this->summary['kills']),
                '総ゲーム数' => number_format($this->summary['games']).'戦',
            ] as $label => $value)
                <div class="rounded-lg border border-zinc-300 bg-zinc-50 px-3 py-2.5">
                    <dt class="text-xs text-zinc-500">{{ $label }}</dt>
                    <dd class="mt-1 text-lg font-bold tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div role="group" aria-label="グラフの期間" class="mt-4 grid grid-cols-3 overflow-hidden rounded-md border border-zinc-400">
            @foreach (['1' => '1ヶ月', '3' => '3ヶ月', 'all' => '全期間'] as $key => $label)
                <button
                    type="button"
                    wire:click="$set('period', '{{ $key }}')"
                    aria-pressed="{{ $period === (string) $key ? 'true' : 'false' }}"
                    class="cursor-pointer border-zinc-400 py-2 text-sm not-first:border-l aria-pressed:bg-accent aria-pressed:font-bold aria-pressed:text-white"
                >{{ $label }}</button>
            @endforeach
        </div>

        <section class="mt-3 rounded-lg border border-zinc-300 bg-zinc-50 p-4">
            <h2 class="mb-3 text-sm font-bold text-zinc-600">K/D比の推移</h2>

            @if ($this->chartPoints->isEmpty())
                <p class="py-16 text-center text-sm text-zinc-500">この期間の記録がありません。</p>
            @else
                <div wire:key="chart-{{ $period }}" wire:ignore x-data="kdChart(@js($this->chartPoints))" class="relative h-48 md:h-64">
                    <canvas x-ref="canvas" role="img" aria-label="K/D比の推移のグラフ。日ごとの数字は、下の戦績履歴で確認できます。"></canvas>
                </div>
            @endif
        </section>

        <section class="mt-6">
            <h2 class="mb-2 font-bold">戦績履歴</h2>

            @php($columns = 'grid grid-cols-[4.9rem_1fr_2.3rem_3.6rem_2.3rem_0.6rem] items-center gap-1 md:grid-cols-[6rem_1fr_4rem_6rem_4rem_1rem] md:gap-3')
            <div class="rounded-lg border border-zinc-300 px-3 text-xs md:px-4 md:text-sm">
                @if ($this->days->isNotEmpty())
                    <div aria-hidden="true" class="{{ $columns }} py-2.5 text-zinc-500">
                        <span>日付</span><span>フィールド</span><span>ゲーム</span><span>キル/デス</span><span>K/D比</span><span></span>
                    </div>
                @endif

                @forelse ($this->days as $day)
                    <a
                        wire:key="day-{{ $day->id }}"
                        href="{{ route('battle-days.show', $day) }}"
                        wire:navigate
                        class="{{ $columns }} border-t border-zinc-200 py-3 tabular-nums hover:bg-zinc-50"
                    >
                        <span>{{ $day->played_on->format('Y/m/d') }}</span>
                        <span class="break-words">{{ $day->field->name }}</span>
                        <span>{{ $day->games_count }}戦</span>
                        <span>{{ (int) $day->total_kills }}K/{{ (int) $day->total_deaths }}D</span>
                        <span class="font-bold">{{ $day->games_count > 0 ? KdRatio::format((int) $day->total_kills, (int) $day->total_deaths) : '—' }}</span>
                        <flux:icon name="chevron-right" class="size-3 text-zinc-400" />
                    </a>
                @empty
                    <p class="py-8 text-center text-sm text-zinc-500">まだ記録がありません。</p>
                @endforelse
            </div>
        </section>
    @endif
</div>
