<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('period', 7); // '2026-07'
            $table->decimal('total_wallet_balance', 15, 2);
            $table->decimal('net_worth', 15, 2);
            $table->integer('total_users');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique('period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
