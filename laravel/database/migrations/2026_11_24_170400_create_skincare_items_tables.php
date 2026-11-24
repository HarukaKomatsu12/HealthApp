<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skincare_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('item_name');
            $table->string('brand')->nullable();
            $table->string('category')->nullable();
            $table->string('care_type', 16);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('skincare_log_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skincare_log_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skincare_item_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['skincare_log_id', 'skincare_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skincare_log_items');
        Schema::dropIfExists('skincare_items');
    }
};
