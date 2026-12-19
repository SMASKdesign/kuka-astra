<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'display_name', 'note', 'is_representative', 'is_published', 'sort_order'])]
class Purity extends Model
{
    use SoftDeletes;

    /** @return BelongsTo<Metal, $this> */
    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }

    /** @return HasOne<PriceSetting, $this> */
    public function priceSetting(): HasOne
    {
        return $this->hasOne(PriceSetting::class);
    }

    protected function casts(): array
    {
        return ['is_representative' => 'boolean', 'is_published' => 'boolean'];
    }
}
