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
        Schema::create('meals', function (Blueprint $table) {
        $table->id();
        $table->foreignId('daily_record_id')->constrained()->cascadeOnDelete(); // 日々の記録ID（外部キー）
        $table->string('meal_type'); // 食事のタイプ（朝食、昼食、夕食、間食など）
        $table->text('content')->nullable(); // 食事内容
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meals');
    }
};
