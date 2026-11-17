<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkincareLog extends Model
{
    public function dailyRecord()
    {
        return $this->belongsTo(DailyRecord::class);
    }
}
