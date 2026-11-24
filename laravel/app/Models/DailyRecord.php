<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyRecord extends Model
{
    /** @var array<int, string> */
    public const MOODS = [
        1 => 'とても悪い',
        2 => '悪い',
        3 => '普通',
        4 => '良い',
        5 => 'とても良い',
    ];

    protected $fillable = [
        'record_date',
        'sleep_hours',
        'active_calories_kcal',
        'mood',
        'memo',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'sleep_hours' => 'decimal:1',
            'active_calories_kcal' => 'integer',
            'mood' => 'integer',
        ];
    }

    public function moodLabel(): ?string
    {
        return self::MOODS[$this->mood] ?? null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class);
    }

    public function skincareLogs(): HasMany
    {
        return $this->hasMany(SkincareLog::class);
    }
}
