<?php

use App\Enums\Region;
use App\Models\BattleDay;
use App\Models\Field;
use App\Models\Game;
use App\Models\User;
use Database\Seeders\FieldSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('地域の一覧は、47都道府県を1回ずつ含む', function () {
    $prefectures = collect(Region::cases())->flatMap(fn (Region $region) => $region->prefectures());

    expect($prefectures)->toHaveCount(47)->and($prefectures->unique())->toHaveCount(47);
});

test('一覧は、地域と名前で絞り込め、非公開のフィールドは出さない', function () {
    Field::factory()->create(['name' => '大阪フィールド', 'prefecture' => '大阪府']);
    Field::factory()->create(['name' => 'Tokyo Field', 'prefecture' => '東京都']);
    Field::factory()->unpublished()->create(['name' => '非公開フィールド', 'prefecture' => '大阪府']);

    Livewire::test('pages::fields')
        ->assertSee('大阪フィールド')->assertSee('Tokyo Field')->assertDontSee('非公開フィールド')
        ->set('region', 'kansai')->assertSee('大阪フィールド')->assertDontSee('Tokyo Field')
        ->set('region', '')->set('search', 'tokyo')->assertSee('Tokyo Field')->assertDontSee('大阪フィールド')
        ->set('search', '%')->assertSee('条件に合うフィールドがありません');
});

test('詳細に、基本情報・情報の時点・経路案内のリンクを出す', function () {
    $field = Field::factory()->create(['name' => 'A&Bフィールド', 'address' => '大阪府テスト市1-2', 'has_parking' => 'yes', 'official_url' => 'https://example.com/']);
    $field->source()->create(['source_url' => 'https://example.com/access', 'fetched_on' => '2026-12-30']);

    $this->get(route('fields.show', $field))->assertOk()
        ->assertSeeInOrder(['A&Bフィールド', '屋外', '住所', '大阪府テスト市1-2', '営業時間', '不明', '駐車場', 'あり', '送迎', '不明'])
        ->assertSee('2026/12/30 時点の情報')->assertSee('https://example.com/')
        ->assertSee('travelmode=driving')->assertSee('travelmode=transit')->assertSee('destination=A%26B');
});

test('取得元が無いフィールドでは、情報の時点を出さない', function () {
    $this->get(route('fields.show', Field::factory()->create()))->assertOk()->assertDontSee('時点の情報');
});

test('非公開のフィールドの詳細は開けない', function () {
    $this->get(route('fields.show', Field::factory()->unpublished()->create()))->assertNotFound();
});

test('このフィールドでの記録は、自分のこのフィールドの分だけを合計する', function () {
    $field = Field::factory()->create();
    $score = ['first_half_kills' => 3, 'second_half_kills' => 3, 'first_half_deaths' => 2, 'second_half_deaths' => 2];
    Game::factory()->for(BattleDay::factory()->for($this->user)->for($field)->create(['played_on' => '2026-01-01']))->count(2)->create($score);
    Game::factory()->for(BattleDay::factory()->for($this->user)->for($field)->create(['played_on' => '2026-02-01']))->create($score);
    Game::factory()->for(BattleDay::factory()->for($this->user))->create();
    Game::factory()->for(BattleDay::factory()->for($field))->create();

    $this->get(route('fields.show', $field))->assertSeeInOrder(['訪問回数', '2回', 'K/D比', '1.50', '総ゲーム数', '3戦']);
});

test('CSV のフィールドを、取得元つきで取り込める', function () {
    $this->seed(FieldSeeder::class);
    $this->seed(FieldSeeder::class);

    expect(Field::count())->toBe(5)
        ->and(Field::with('source')->get()->every(fn (Field $field) => $field->is_published && $field->source !== null))->toBeTrue();
});
