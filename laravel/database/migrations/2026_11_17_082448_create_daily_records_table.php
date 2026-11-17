<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // ユーザーID（外部キー）
            $table->date('record_date'); // 記録日
            $table->decimal('sleep_hours', 3, 1)->nullable(); // 睡眠時間（例: 7.5時間）
            $table->string('exercise_amount')->nullable(); // 運動量
            $table->string('mood')->nullable(); // 気分
            $table->text('memo')->nullable(); // 自由記述メモ
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_records');
    }
};
