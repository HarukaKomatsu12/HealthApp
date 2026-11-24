<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Meal extends Model
{
    /** @var array<string, string> */
    public const TYPES = [
        'breakfast' => '朝食',
        'lunch' => '昼食',
        'dinner' => '夕食',
        'snack' => '間食',
        'other' => 'その他',
    ];

    protected $fillable = [
        'meal_type',
        'content',
    ];

    public function typeLabel(): string
    {
        return self::TYPES[$this->meal_type] ?? $this->meal_type;
    }

    public function dailyRecord(): BelongsTo
    {
        return $this->belongsTo(DailyRecord::class);
    }
}
