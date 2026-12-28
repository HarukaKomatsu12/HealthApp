<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * MySQL の UNIQUE は NULL 同士を重複とみなさない。
     * other のときだけ NULL になる生成列を作り、その列で
     * 「同じ日の other 以外は1件まで」をデータベース側でも守る。
     */
    public function up(): void
    {
        $duplicates = DB::table('meals')
            ->select('daily_record_id', 'meal_type', DB::raw('COUNT(*) as duplicate_count'))
            ->where('meal_type', '!=', 'other')
            ->groupBy('daily_record_id', 'meal_type')
            ->having('duplicate_count', '>', 1)
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                '同じ日の記録に、other 以外の食事区分が重複しています。重複データを確認してから、このマイグレーションを再実行してください。'
            );
        }

        Schema::table('meals', function (Blueprint $table) {
            $table->string('unique_meal_type')
                ->nullable()
                ->storedAs("case when meal_type = 'other' then null else meal_type end")
                ->after('meal_type');

            $table->unique(
                ['daily_record_id', 'unique_meal_type'],
                'meals_daily_record_unique_meal_type_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meals', function (Blueprint $table) {
            // 複合 UNIQUE の先頭列が外部キー用インデックスとしても使われるため、
            // 先に外部キーを外してから UNIQUE と生成列を戻す。
            $table->dropForeign(['daily_record_id']);
            $table->dropUnique('meals_daily_record_unique_meal_type_unique');
            $table->dropColumn('unique_meal_type');
            $table->foreign('daily_record_id')
                ->references('id')
                ->on('daily_records')
                ->cascadeOnDelete();
        });
    }
};
