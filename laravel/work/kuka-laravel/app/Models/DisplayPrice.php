<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'publication_id', 'metal_id', 'purity_id', 'purity_code', 'purity_name', 'note',
    'is_representative', 'source', 'reference_price', 'coefficient', 'adjustment',
    'display_price', 'sort_order',
])]
class DisplayPrice extends Model
{
    /** @return BelongsTo<PricePublication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(PricePublication::class, 'publication_id');
    }

    /** @return BelongsTo<Metal, $this> */
    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }

    protected function casts(): array
    {
        return ['is_representative' => 'boolean'];
    }
}
