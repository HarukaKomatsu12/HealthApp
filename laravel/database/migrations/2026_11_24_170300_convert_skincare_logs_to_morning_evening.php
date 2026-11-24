<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('skincare_logs')->count() > 0) {
            throw new RuntimeException('skincare_logs に既存データがあるため、朝・夜への変換を中止しました。');
        }

        Schema::table('skincare_logs', function (Blueprint $table) {
            $table->string('log_type', 16)->after('daily_record_id');
            $table->unsignedTinyInteger('skin_condition')->nullable()->after('log_type');
            $table->text('memo')->nullable()->after('skin_condition');
        });

        Schema::table('skincare_logs', function (Blueprint $table) {
            $table->dropColumn(['care_name', 'note']);
            $table->unique(['daily_record_id', 'log_type']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('この変換は自動では元に戻せません。');
    }
};
