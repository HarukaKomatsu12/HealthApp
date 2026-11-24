<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SkincareLog extends Model
{
    /** @var array<string, string> */
    public const LOG_TYPES = [
        'morning' => '朝',
        'evening' => '夜',
    ];

    /** @var array<int, string> */
    public const SKIN_CONDITIONS = [
        1 => 'とても悪い',
        2 => '悪い',
        3 => '普通',
        4 => '良い',
        5 => 'とても良い',
    ];

    protected $fillable = [
        'log_type',
        'skin_condition',
        'memo',
    ];

    protected function casts(): array
    {
        return [
            'skin_condition' => 'integer',
        ];
    }

    public function typeLabel(): string
    {
        return self::LOG_TYPES[$this->log_type] ?? $this->log_type;
    }

    public function skinLabel(): ?string
    {
        return self::SKIN_CONDITIONS[$this->skin_condition] ?? null;
    }

    public function dailyRecord(): BelongsTo
    {
        return $this->belongsTo(DailyRecord::class);
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(SkincareItem::class, 'skincare_log_items')
            ->withTimestamps();
    }
}
