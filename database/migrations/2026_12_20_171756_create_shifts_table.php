<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('opening_cash')->default(0);
            $table->unsignedInteger('cash_sales')->default(0);
            $table->unsignedInteger('qris_sales')->default(0);
            $table->unsignedInteger('total_revenue')->default(0);
            $table->unsignedInteger('total_orders')->default(0);
            $table->unsignedInteger('expected_cash')->default(0);
            $table->unsignedInteger('actual_cash')->default(0);
            $table->integer('difference')->default(0); // bisa negatif jika kas kurang
            $table->timestamp('closed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
