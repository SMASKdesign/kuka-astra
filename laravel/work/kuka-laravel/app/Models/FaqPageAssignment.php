<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'faq_id', 'page_key', 'enabled', 'sort_order', 'featured',
    'draft_enabled', 'draft_sort_order', 'draft_featured',
])]
class FaqPageAssignment extends Model
{
    public function faq(): BelongsTo { return $this->belongsTo(Faq::class); }

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean', 'featured' => 'boolean',
            'draft_enabled' => 'boolean', 'draft_featured' => 'boolean',
            'sort_order' => 'integer', 'draft_sort_order' => 'integer',
        ];
    }
}
