<?php

namespace App\Enums;

enum LogType: string
{
    case Morning = 'morning';
    case Evening = 'evening';

    public function label(): string
    {
        return match ($this) {
            self::Morning => '朝',
            self::Evening => '夜',
        };
    }
}
