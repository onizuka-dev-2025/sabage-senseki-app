<?php

namespace App\Models;

use App\Enums\Availability;
use App\Enums\IndoorOutdoor;
use Database\Factories\FieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $prefecture
 * @property string $address
 * @property IndoorOutdoor $indoor_outdoor
 * @property Availability $has_parking
 * @property Availability $has_shuttle
 * @property bool $is_published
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
}
