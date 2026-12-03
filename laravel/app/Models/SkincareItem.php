<?php

namespace App\Models;

use App\Enums\CareType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkincareItem extends Model
{
    protected $fillable = [
        'item_name',
        'brand',
        'category',
        'care_type',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'care_type' => CareType::class,
            'archived_at' => 'datetime',
        ];
    }

    public function careTypeLabel(): string
    {
        return $this->care_type?->label() ?? '';
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logItems(): HasMany
    {
        return $this->hasMany(SkincareLogItem::class);
    }
}
