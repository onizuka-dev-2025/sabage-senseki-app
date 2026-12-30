<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\KdRatio;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nickname
 * @property string $email
 * @property string $password
 * @property UserRole $role
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['nickname', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * role は Fillable に入れない（送られてきた値で管理者やゲストになれないようにする）。
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['role' => UserRole::General->value];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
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
     * @return HasMany<Inquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    /**
     * @return HasManyThrough<Game, BattleDay, $this>
     */
    public function games(): HasManyThrough
    {
        return $this->hasManyThrough(Game::class, BattleDay::class);
    }

    /**
     * 通算の合計。1件ずつ読み込まずにデータベースで計算する。
     *
     * @return array{games: int, kills: int, deaths: int, kd: string}
     */
    public function battleTotals(): array
    {
        $total = $this->games()->toBase()->selectRaw(
            'COUNT(*) AS games,
            COALESCE(SUM(first_half_kills + second_half_kills), 0) AS kills,
            COALESCE(SUM(first_half_deaths + second_half_deaths), 0) AS deaths'
        )->first();

        $kills = (int) $total->kills;
        $deaths = (int) $total->deaths;

        return [
            'games' => (int) $total->games,
            'kills' => $kills,
            'deaths' => $deaths,
            'kd' => KdRatio::format($kills, $deaths),
        ];
    }

    /**
     * ゲストログイン用の共用アカウントかどうか。
     */
    public function isGuest(): bool
    {
        return $this->role === UserRole::Guest;
    }
}
