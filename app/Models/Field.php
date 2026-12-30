<?php

namespace App\Models;

use App\Enums\Availability;
use App\Enums\IndoorOutdoor;
use Database\Factories\FieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name
 * @property string $prefecture
 * @property string $address
 * @property string $latitude
 * @property string $longitude
 * @property string|null $official_url
 * @property string|null $business_hours
 * @property IndoorOutdoor $indoor_outdoor
 * @property Availability $has_parking
 * @property Availability $has_shuttle
 * @property bool $is_published
 * @property-read FieldSource|null $source
 */
#[Fillable([
    'name', 'prefecture', 'address', 'latitude', 'longitude', 'official_url', 'business_hours',
    'indoor_outdoor', 'has_parking', 'has_shuttle', 'is_published',
])]
class Field extends Model
{
    /** @use HasFactory<FieldFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'indoor_outdoor' => IndoorOutdoor::class,
            'has_parking' => Availability::class,
            'has_shuttle' => Availability::class,
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return HasMany<BattleDay, $this>
     */
    public function battleDays(): HasMany
    {
        return $this->hasMany(BattleDay::class);
    }

    /**
     * @return HasOne<FieldSource, $this>
     */
    public function source(): HasOne
    {
        return $this->hasOne(FieldSource::class);
    }

    /**
     * Googleマップを経路案内の状態で開く URL（API は使わない）。
     *
     * @param  'driving'|'transit'  $mode
     */
    public function directionsUrl(string $mode): string
    {
        // 緯度・経度はおおよその位置のことがあるので、名前と住所で探す
        return 'https://www.google.com/maps/dir/?'.http_build_query([
            'api' => 1,
            'destination' => $this->name.' '.$this->address,
            'travelmode' => $mode,
        ]);
    }
}
