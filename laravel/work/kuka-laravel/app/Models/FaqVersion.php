<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['faq_id', 'question', 'answer', 'version_number', 'created_by'])]
class FaqVersion extends Model
{
    public const UPDATED_AT = null;

    public function faq(): BelongsTo { return $this->belongsTo(Faq::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    protected function casts(): array { return ['version_number' => 'integer']; }
}
