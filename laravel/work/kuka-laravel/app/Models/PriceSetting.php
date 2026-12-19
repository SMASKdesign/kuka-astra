<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['purity_id', 'source', 'coefficient', 'adjustment', 'calculated_price', 'version'])]
class PriceSetting extends Model
{
    /** @return BelongsTo<Purity, $this> */
    public function purity(): BelongsTo
    {
        return $this->belongsTo(Purity::class);
    }
}
