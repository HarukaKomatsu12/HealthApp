<?php

namespace App\Models;

use App\Enums\MealType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Meal extends Model
{
    protected $fillable = [
        'meal_type',
        'content',
    ];

    protected function casts(): array
    {
        return [
            'meal_type' => MealType::class,
        ];
    }

    public function typeLabel(): string
    {
        return $this->meal_type?->label() ?? '';
    }

    public function dailyRecord(): BelongsTo
    {
        return $this->belongsTo(DailyRecord::class);
    }
}
