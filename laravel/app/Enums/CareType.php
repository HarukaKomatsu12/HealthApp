<?php

namespace App\Enums;

enum CareType: string
{
    case Regular = 'regular';
    case Special = 'special';

    public function label(): string
    {
        return match ($this) {
            self::Regular => '通常ケア',
            self::Special => 'スペシャルケア',
        };
    }
}
