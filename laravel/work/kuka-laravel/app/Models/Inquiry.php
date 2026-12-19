<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['customer_type', 'locale', 'category', 'name', 'company', 'email', 'phone', 'message', 'attachments', 'agreed', 'status', 'admin_note', 'ip_address', 'user_agent', 'handled_by', 'handled_at'])]
class Inquiry extends Model
{
    use SoftDeletes;

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['attachments' => 'array', 'agreed' => 'boolean', 'handled_at' => 'datetime'];
    }
}
