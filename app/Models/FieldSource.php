<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * フィールド情報の取得元と、いつの時点の情報か。
 *
 * @property int $field_id
 * @property string $source_url
 * @property CarbonImmutable $fetched_on
 */
#[Fillable(['source_url', 'fetched_on'])]
class FieldSource extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['fetched_on' => 'immutable_date:Y-m-d'];
    }

    /**
     * @return BelongsTo<Field, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
