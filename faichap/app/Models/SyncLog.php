<?php

namespace App\Models;

use App\Enums\SyncStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Échange avec l'outil de gestion existant (section 4.2). */
class SyncLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => SyncStatus::class,
            'request' => 'array',
            'response' => 'array',
            'next_retry_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
