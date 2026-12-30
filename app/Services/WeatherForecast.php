<?php

namespace App\Services;

use App\Models\Field;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Open-Meteo から7日分の天気予報を1回で取得する。
 * DB の表には保存せず、一定時間キャッシュして再取得を減らす。
 *
 * @phpstan-type Day array{date: string, icon: string, label: string, max: int, min: int, rain: int|null}
 */
class WeatherForecast
{
    private const URL = 'https://api.open-meteo.com/v1/forecast';

    /**
     * 取得できなかったときは null を返す（フィールドのほかの情報は見られるようにする）。
     *
     * @return list<Day>|null
     */
    public function for(Field $field): ?array
    {
        // 日付が変わったら、前の日から始まる予報を使わない
        $key = sprintf('weather:%s:%s:%s', $field->latitude, $field->longitude, today()->format('Y-m-d'));

        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached['days'];
        }

        $days = $this->fetch($field);

        // 失敗したときも短い間だけ覚えて、止まっている API に何度も問い合わせない
        Cache::put($key, ['days' => $days], $days === null ? now()->addMinute() : now()->addHours(3));

        return $days;
    }

    /**
     * @return list<Day>|null
     */
    private function fetch(Field $field): ?array
    {
        try {
            $daily = Http::connectTimeout(3)->timeout(5)->get(self::URL, [
                'latitude' => $field->latitude,
                'longitude' => $field->longitude,
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                'timezone' => 'Asia/Tokyo',
                'forecast_days' => 7,
            ])->throw()->json('daily');

            $days = [];

            foreach ($daily['time'] as $i => $date) {
                [$icon, $label] = $this->describe($daily['weather_code'][$i]);
                $rain = $daily['precipitation_probability_max'][$i] ?? null;

                $days[] = [
                    'date' => CarbonImmutable::parse($date)->format('Y-m-d'),
                    'icon' => $icon,
                    'label' => $label,
                    'max' => (int) round($daily['temperature_2m_max'][$i]),
                    'min' => (int) round($daily['temperature_2m_min'][$i]),
                    'rain' => $rain === null ? null : (int) $rain,
                ];
            }

            return $days;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * WMO の天気コードを、絵文字と日本語に直す。
     *
     * @return array{string, string}
     */
    private function describe(int $code): array
    {
        return match (true) {
            $code <= 1 => ['☀️', '晴れ'],
            $code === 2 => ['🌤️', '晴れ時々くもり'],
            $code === 3 => ['☁️', 'くもり'],
            in_array($code, [45, 48], true) => ['🌫️', '霧'],
            in_array($code, [71, 73, 75, 77, 85, 86], true) => ['❄️', '雪'],
            $code >= 95 => ['⛈️', '雷雨'],
            default => ['☔', '雨'],
        };
    }
}
