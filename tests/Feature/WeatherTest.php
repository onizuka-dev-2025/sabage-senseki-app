<?php

use App\Models\Field;
use App\Models\User;
use App\Services\WeatherForecast;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function weatherResponse(): array
{
    return ['daily' => [
        'time' => ['2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02', '2027-01-03', '2027-01-04', '2027-01-05'],
        'weather_code' => [0, 2, 3, 45, 61, 73, 95],
        'temperature_2m_max' => [8.7, 8.8, 13.9, 7.9, 6.0, 7.4, 7.7],
        'temperature_2m_min' => [0.5, 1.1, 0.2, -0.6, -2.0, -3.2, -1.6],
        'precipitation_probability_max' => [22, 83, 67, 0, null, 2, 1],
    ]];
}

beforeEach(function () {
    Http::preventStrayRequests();
    $this->travelTo('2026-12-30 12:00:00');
    $this->field = Field::factory()->create();
});

test('7日分を1回で取得し、2回目はキャッシュを使う', function () {
    Http::fake(['api.open-meteo.com/*' => Http::response(weatherResponse())]);

    $days = app(WeatherForecast::class)->for($this->field);
    app(WeatherForecast::class)->for($this->field);

    expect(array_column($days, 'label'))->toBe(['晴れ', '晴れ時々くもり', 'くもり', '霧', '雨', '雪', '雷雨'])
        ->and($days[0]['max'])->toBe(9)->and($days[4]['rain'])->toBeNull();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['forecast_days'] == 7 && $request['timezone'] === 'Asia/Tokyo');
});

test('日付が変わると、新しい予報を取得する', function () {
    Http::fake(['api.open-meteo.com/*' => Http::response(weatherResponse())]);

    $this->travelTo('2026-12-30 23:59:00');
    app(WeatherForecast::class)->for($this->field);
    $this->travelTo('2026-12-31 00:01:00');
    app(WeatherForecast::class)->for($this->field);

    Http::assertSentCount(2);
});

test('天気の API が止まっていても、画面は表示でき、続けて問い合わせない', function (int $status, mixed $body) {
    Http::fake(['api.open-meteo.com/*' => Http::response($body, $status)]);
    Livewire::withoutLazyLoading();

    $this->actingAs(User::factory()->create());
    $this->get(route('fields.show', $this->field))->assertOk()->assertSee('今は天気予報を表示できません')->assertSee($this->field->address);
    $this->get(route('fields.show', $this->field))->assertOk();

    Http::assertSentCount(1);
})->with(['エラー' => [500, 'error'], '中身がおかしい' => [200, ['daily' => []]]]);
