<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, int> */
    private const MOOD_MAP = [
        'つらい' => 1,
        '悪い' => 2,
        '普通' => 3,
        '良い' => 4,
    ];

    public function up(): void
    {
        $unknown = DB::table('daily_records')
            ->whereNotNull('mood')
            ->whereNotIn('mood', array_keys(self::MOOD_MAP))
            ->count();

        if ($unknown > 0) {
            throw new RuntimeException('対応表にない気分があるため、daily_records の変換を中止しました。');
        }

        Schema::table('daily_records', function (Blueprint $table) {
            $table->unsignedInteger('active_calories_kcal')->nullable()->after('sleep_hours');
            $table->unsignedTinyInteger('mood_score')->nullable()->after('active_calories_kcal');
        });

        foreach (self::MOOD_MAP as $label => $score) {
            DB::table('daily_records')->where('mood', $label)->update(['mood_score' => $score]);
        }

        Schema::table('daily_records', function (Blueprint $table) {
            $table->dropColumn(['exercise_amount', 'mood']);
        });

        Schema::table('daily_records', function (Blueprint $table) {
            $table->unsignedTinyInteger('mood')->nullable()->after('active_calories_kcal');
        });

        DB::table('daily_records')->update(['mood' => DB::raw('mood_score')]);

        Schema::table('daily_records', function (Blueprint $table) {
            $table->dropColumn('mood_score');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('この変換は自動では元に戻せません。');
    }
};
