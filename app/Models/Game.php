<?php

namespace App\Models;

use App\Enums\GameResult;
use App\Support\KdRatio;
use Database\Factories\GameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 1ゲームの記録（前半戦と後半戦）。
 *
 * @property int $id
 * @property int $battle_day_id
 * @property int $first_half_kills
 * @property int $first_half_deaths
 * @property GameResult $first_half_result
 * @property int $second_half_kills
 * @property int $second_half_deaths
 * @property GameResult $second_half_result
 * @property-read BattleDay $battleDay
 */
#[Fillable([
    'first_half_kills', 'first_half_deaths', 'first_half_result',
    'second_half_kills', 'second_half_deaths', 'second_half_result',
])]
class Game extends Model
{
    /** @use HasFactory<GameFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_half_result' => GameResult::class,
            'second_half_result' => GameResult::class,
        ];
    }

    /**
     * @return BelongsTo<BattleDay, $this>
     */
    public function battleDay(): BelongsTo
    {
        return $this->belongsTo(BattleDay::class);
    }

    public function kills(): int
    {
        return $this->first_half_kills + $this->second_half_kills;
    }

    public function deaths(): int
    {
        return $this->first_half_deaths + $this->second_half_deaths;
    }

    public function kdRatio(): string
    {
        return KdRatio::format($this->kills(), $this->deaths());
    }

    public function resultLabel(): string
    {
        return "前半 {$this->first_half_result->label()}・後半 {$this->second_half_result->label()}";
    }
}
