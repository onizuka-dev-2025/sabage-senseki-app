<?php

use App\Models\Field;
use App\Support\KdRatio;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('フィールド詳細')] #[Layout('layouts::app', ['back' => 'fields'])] class extends Component {
    #[Locked]
    public Field $field;

    public function mount(Field $field): void
    {
        abort_unless($field->is_published, 404);

        $this->field = $field;
    }

    /**
     * このフィールドでの自分の記録。
     *
     * @return array{visits: int, games: int, kd: string}
     */
    #[Computed]
    public function record(): array
    {
        $total = Auth::user()->games()->where('battle_days.field_id', $this->field->id)->toBase()->selectRaw(
            'COUNT(*) AS games,
            COALESCE(SUM(first_half_kills + second_half_kills), 0) AS kills,
            COALESCE(SUM(first_half_deaths + second_half_deaths), 0) AS deaths'
        )->first();

        return [
            'visits' => Auth::user()->battleDays()->whereBelongsTo($this->field)->count(),
            'games' => (int) $total->games,
            'kd' => (int) $total->games === 0 ? '—' : KdRatio::format((int) $total->kills, (int) $total->deaths),
        ];
    }
}; ?>

<div>
    <h1 class="text-xl font-bold">{{ $field->name }}</h1>
    <p class="mt-1.5"><span class="rounded bg-zinc-100 px-2 py-0.5 text-xs">{{ $field->indoor_outdoor->label() }}</span></p>

    <section class="mt-6">
        <h2 class="mb-2 text-sm font-bold text-zinc-600">基本情報</h2>
        <dl class="divide-y divide-zinc-200 rounded-xl border border-zinc-300 px-4 text-sm">
            @foreach ([
                '住所' => $field->address,
                '営業時間' => $field->business_hours ?? '不明',
                '駐車場' => $field->has_parking->label(),
                '送迎' => $field->has_shuttle->label(),
            ] as $label => $value)
                <div class="flex gap-4 py-3">
                    <dt class="w-16 shrink-0 font-bold text-zinc-600">{{ $label }}</dt>
                    <dd class="min-w-0 break-words">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($field->source)
            <p class="mt-2 text-xs text-zinc-500">{{ $field->source->fetched_on->format('Y/m/d') }} 時点の情報です。行く前に公式サイトで確認してください。</p>
        @endif
        @if ($field->official_url)
            <p class="mt-2"><x-external-link :href="$field->official_url">公式サイトを見る</x-external-link></p>
        @endif
    </section>

    <section class="mt-7">
        <h2 class="mb-2 text-sm font-bold text-zinc-600">アクセス</h2>
        <div class="grid grid-cols-2 gap-3">
            @foreach (['driving' => '車で行く', 'transit' => '電車で行く'] as $mode => $label)
                <flux:button :href="$field->directionsUrl($mode)" target="_blank" rel="noopener noreferrer" icon:trailing="arrow-top-right-on-square" class="h-12! w-full">{{ $label }}</flux:button>
            @endforeach
        </div>
        <p class="mt-2 text-xs text-zinc-500">Googleマップが開きます。</p>
    </section>

    <section class="mt-7">
        <h2 class="mb-2 text-sm font-bold text-zinc-600">天気予報（7日間）</h2>
        <livewire:field-weather :$field defer />
        <p class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <x-external-link href="https://www.jma.go.jp/bosai/forecast/">詳しい天気を見る（気象庁）</x-external-link>
            <x-external-link href="https://open-meteo.com/" class="text-xs text-zinc-500">天気データ：Open-Meteo</x-external-link>
        </p>
    </section>

    <section class="mt-7">
        <h2 class="mb-2 text-sm font-bold text-zinc-600">このフィールドでの記録</h2>
        <dl class="grid grid-cols-3 gap-2 md:gap-3">
            @foreach ([
                '訪問回数' => $this->record['visits'].'回',
                'K/D比' => $this->record['kd'],
                '総ゲーム数' => $this->record['games'].'戦',
            ] as $label => $value)
                <div class="rounded-lg border border-zinc-300 bg-zinc-50 px-3 py-2.5">
                    <dt class="text-xs text-zinc-500">{{ $label }}</dt>
                    <dd class="mt-1 text-lg font-bold tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>
