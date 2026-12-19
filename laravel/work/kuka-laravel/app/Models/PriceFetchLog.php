<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'source', 'metal_id', 'status', 'source_date',
    'purchase_price', 'retail_price', 'purchase_diff', 'retail_diff', 'message',
])]
class PriceFetchLog extends Model
{
    /** @return BelongsTo<Metal, $this> */
    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }

    protected function casts(): array
    {
        return ['source_date' => 'date'];
    }
}
