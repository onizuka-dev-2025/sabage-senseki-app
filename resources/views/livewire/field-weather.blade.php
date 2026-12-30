<?php

use App\Models\Field;
use App\Services\WeatherForecast;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

// 天気の API が遅くても、フィールドの情報は先に表示する（画面を開いたあとに読み込む）
new class extends Component {
    #[Locked]
    public Field $field;

    /**
     * @return list<array{date: string, icon: string, label: string, max: int, min: int, rain: int|null}>|null
     */
    #[Computed]
    public function days(): ?array
    {
        return app(WeatherForecast::class)->for($this->field);
    }

    public function placeholder(): string
    {
        return '<div class="flex h-32 items-center justify-center rounded-lg bg-zinc-100 text-sm text-zinc-500">天気予報を読み込んでいます…</div>';
    }
}; ?>

<div>
    @if ($this->days === null)
        <p class="flex h-32 items-center justify-center rounded-lg bg-zinc-100 px-4 text-center text-sm text-zinc-500">今は天気予報を表示できません。時間をおいて開き直してください。</p>
    @else
        <ol class="grid grid-cols-7 gap-1 md:gap-2">
            @foreach ($this->days as $day)
                @php($date = Carbon\CarbonImmutable::parse($day['date']))
                <li class="rounded-md bg-zinc-100 py-2 text-center text-[11px] tabular-nums md:text-xs">
                    <span @class(['block font-bold', 'text-blue-700' => $date->isSaturday(), 'text-red-700' => $date->isSunday()])>{{ $date->isoFormat('dd') }}</span>
                    <span class="block text-zinc-500">{{ $date->format('n/j') }}</span>
                    <span class="my-1 block text-xl" role="img" aria-label="{{ $day['label'] }}" title="{{ $day['label'] }}">{{ $day['icon'] }}</span>
                    <span class="block"><span class="sr-only">最高</span><span class="text-red-700">{{ $day['max'] }}°</span></span>
                    <span class="block"><span class="sr-only">最低</span><span class="text-blue-700">{{ $day['min'] }}°</span></span>
                    <span class="mt-1 block text-zinc-600"><span class="sr-only">降水確率</span>{{ $day['rain'] === null ? '—' : $day['rain'].'%' }}</span>
                </li>
            @endforeach
        </ol>
        <p class="mt-1.5 text-xs text-zinc-500">上から、最高気温・最低気温・降水確率です。</p>
    @endif
</div>
