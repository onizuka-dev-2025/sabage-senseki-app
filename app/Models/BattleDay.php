<?php

namespace App\Models;

use App\Enums\GameResult;
use App\Support\KdRatio;
use Carbon\CarbonImmutable;
use Database\Factories\BattleDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 1日ぶんの記録（1人・1日・1フィールドにつき1件）。
 *
 * @property int $id
 * @property int $user_id
 * @property int $field_id
 * @property CarbonImmutable $played_on
 * @property string|null $comment
 * @property-read Field $field
 */
#[Fillable(['field_id', 'played_on', 'comment'])]
class BattleDay extends Model
{
    /** @use HasFactory<BattleDayFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['played_on' => 'immutable_date:Y-m-d'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Field, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    /**
     * 追加した順（1ゲーム目、2ゲーム目…）に並べる。
     *
     * @return HasMany<Game, $this>
     */
    public function games(): HasMany
    {
        return $this->hasMany(Game::class)->orderBy('id');
    }

    public function kills(): int
    {
        return $this->games->sum(fn (Game $game): int => $game->kills());
    }

    public function deaths(): int
    {
        return $this->games->sum(fn (Game $game): int => $game->deaths());
    }

    public function kdRatio(): string
    {
        return KdRatio::format($this->kills(), $this->deaths());
    }

    /**
     * 勝率（%）。前半・後半をそれぞれ1勝負と数え、勝ち÷（勝ち＋負け）で出す。
     * 引き分けと不明は除く。勝ちも負けも無い日は null。
     */
    public function winRate(): ?int
    {
        $results = $this->games->flatMap(fn (Game $game): array => [$game->first_half_result, $game->second_half_result]);
        $wins = $results->filter(fn (GameResult $result): bool => $result === GameResult::Win)->count();
        $losses = $results->filter(fn (GameResult $result): bool => $result === GameResult::Lose)->count();

        return $wins + $losses === 0 ? null : (int) round($wins / ($wins + $losses) * 100);
    }
}
