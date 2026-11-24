<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skincare_logs', function (Blueprint $table) {
            $table->foreignId('daily_record_id')->after('id')->constrained()->cascadeOnDelete();
            $table->string('care_name')->after('daily_record_id');
            $table->text('note')->nullable()->after('care_name');
        });
    }

    public function down(): void
    {
        Schema::table('skincare_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('daily_record_id');
            $table->dropColumn(['care_name', 'note']);
        });
    }
};
