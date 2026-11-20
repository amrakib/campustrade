<?php

namespace App\Models;

use App\Enums\AdminActionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * F19 audit log. Append-only: a PostgreSQL trigger rejects UPDATE and DELETE.
 */
class AdminAction extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'report_id', 'action', 'target_type', 'target_id', 'note'];

    protected function casts(): array
    {
        return ['action' => AdminActionType::class];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }
}
