<?php

namespace App\Models;

use App\Enums\InquiryCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * お問い合わせ。対応状況（status）と対応メモ（admin_memo）は管理画面で使う。
 *
 * @property int $id
 * @property int $user_id
 * @property InquiryCategory $category
 * @property string $body
 * @property string|null $user_agent
 */
#[Fillable(['category', 'body', 'user_agent'])]
class Inquiry extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['category' => InquiryCategory::class];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
