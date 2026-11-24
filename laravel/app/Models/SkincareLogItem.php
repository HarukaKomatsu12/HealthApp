<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkincareLogItem extends Model
{
    protected $fillable = [
        'skincare_log_id',
        'skincare_item_id',
    ];

    public function skincareLog(): BelongsTo
    {
        return $this->belongsTo(SkincareLog::class);
    }

    public function skincareItem(): BelongsTo
    {
        return $this->belongsTo(SkincareItem::class);
    }
}
