<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<string, string> */
    private const MEAL_MAP = [
        '朝食' => 'breakfast',
        '昼食' => 'lunch',
        '夕食' => 'dinner',
        '間食' => 'snack',
        'その他' => 'other',
    ];

    public function up(): void
    {
        $allowed = array_merge(array_keys(self::MEAL_MAP), array_values(self::MEAL_MAP));
        $unexpected = DB::table('meals')
            ->whereNotIn('meal_type', $allowed)
            ->distinct()
            ->pluck('meal_type');

        if ($unexpected->isNotEmpty()) {
            throw new RuntimeException('想定外の食事区分があるため、meals の変換を中止しました: '.$unexpected->implode(', '));
        }

        foreach (self::MEAL_MAP as $label => $code) {
            DB::table('meals')->where('meal_type', $label)->update(['meal_type' => $code]);
        }
    }

    public function down(): void
    {
        foreach (array_flip(self::MEAL_MAP) as $code => $label) {
            DB::table('meals')->where('meal_type', $code)->update(['meal_type' => $label]);
        }
    }
};
