<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyRecord extends Model
{
        // ユーザーに属している
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 食事データをたくさん持っている
    public function meals()
    {
        return $this->hasMany(Meal::class);
    }

    // スキンケアデータをたくさん持っている
    public function skincareLogs()
    {
        return $this->hasMany(SkincareLog::class);
    }
}
