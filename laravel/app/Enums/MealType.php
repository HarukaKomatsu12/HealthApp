<?php

namespace App\Enums;

enum MealType: string
{
    case Breakfast = 'breakfast';
    case Lunch = 'lunch';
    case Dinner = 'dinner';
    case Snack = 'snack';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Breakfast => '朝食',
            self::Lunch => '昼食',
            self::Dinner => '夕食',
            self::Snack => '間食',
            self::Other => 'その他',
        };
    }
}
