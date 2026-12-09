<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('record_date');
            $table->decimal('sleep_hours', 3, 1)->nullable();
            $table->unsignedInteger('active_calories_kcal')->nullable();
            $table->unsignedTinyInteger('mood')->nullable();
            $table->text('memo')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'record_date']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE daily_records ADD CONSTRAINT chk_daily_records_sleep_hours CHECK (sleep_hours BETWEEN 0 AND 24)');
            DB::statement('ALTER TABLE daily_records ADD CONSTRAINT chk_daily_records_mood CHECK (mood BETWEEN 1 AND 5)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_records');
    }
};
