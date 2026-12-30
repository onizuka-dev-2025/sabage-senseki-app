<?php

namespace App\Models;

use App\Enums\UserRole;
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
     * @return HasManyThrough<Game, BattleDay, $this>
     */
    public function games(): HasManyThrough
    {
        return $this->hasManyThrough(Game::class, BattleDay::class);
    }

    /**
     * ゲストログイン用の共用アカウントかどうか。
     */
    public function isGuest(): bool
    {
        return $this->role === UserRole::Guest;
    }
}
