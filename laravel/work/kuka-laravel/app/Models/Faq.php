<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_key', 'status', 'sort_order', 'current_version_id', 'draft_version_id',
    'published_at', 'archived_at', 'created_by', 'updated_by',
])]
class Faq extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    public function currentVersion(): BelongsTo { return $this->belongsTo(FaqVersion::class, 'current_version_id'); }
    public function draftVersion(): BelongsTo { return $this->belongsTo(FaqVersion::class, 'draft_version_id'); }
    public function versions(): HasMany { return $this->hasMany(FaqVersion::class)->latest('version_number'); }
    public function assignments(): HasMany { return $this->hasMany(FaqPageAssignment::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function updater(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED)->whereNotNull('current_version_id');
    }

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'published_at' => 'datetime', 'archived_at' => 'datetime'];
    }
}
