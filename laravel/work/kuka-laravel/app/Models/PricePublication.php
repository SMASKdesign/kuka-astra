<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['metal_id', 'published_by', 'reason', 'published_at'])]
class PricePublication extends Model
{
    /** @return BelongsTo<Metal, $this> */
    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }

    /** @return HasMany<DisplayPrice, $this> */
    public function displayPrices(): HasMany
    {
        return $this->hasMany(DisplayPrice::class, 'publication_id')->orderBy('sort_order');
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }
}
