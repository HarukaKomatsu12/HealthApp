<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkincareItem extends Model
{
    /** @var array<string, string> */
    public const CARE_TYPES = [
        'regular' => '通常ケア',
        'special' => 'スペシャルケア',
    ];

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
            'archived_at' => 'datetime',
        ];
    }

    public function careTypeLabel(): string
    {
        return self::CARE_TYPES[$this->care_type] ?? $this->care_type;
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
