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
        Schema::create('skincare_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_record_id')->constrained()->cascadeOnDelete();
            $table->string('log_type', 16);
            $table->unsignedTinyInteger('skin_condition')->nullable();
            $table->text('memo')->nullable();
            $table->timestamps();

            $table->unique(['daily_record_id', 'log_type']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE skincare_logs ADD CONSTRAINT chk_skincare_logs_skin_condition CHECK (skin_condition BETWEEN 1 AND 5)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skincare_logs');
    }
};
