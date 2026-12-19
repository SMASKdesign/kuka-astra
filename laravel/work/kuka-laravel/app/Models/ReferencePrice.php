<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['metal_id', 'source', 'price', 'updated_by'])]
class ReferencePrice extends Model
{
    /** @return BelongsTo<Metal, $this> */
    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }
}
