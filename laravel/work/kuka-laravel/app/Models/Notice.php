<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['created_by', 'slug', 'title', 'category_code', 'excerpt', 'body', 'is_important', 'is_indexable', 'status', 'publish_at'])]
class Notice extends Model
{
    use SoftDeletes;

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** 公開サイトに出る状態か（予約は時刻を過ぎていれば公開扱い） */
    public function isVisible(): bool
    {
        return $this->status === 'published'
            || ($this->status === 'scheduled' && $this->publish_at !== null && $this->publish_at->isPast());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['body' => 'array', 'is_important' => 'boolean', 'is_indexable' => 'boolean', 'publish_at' => 'datetime'];
    }
}
