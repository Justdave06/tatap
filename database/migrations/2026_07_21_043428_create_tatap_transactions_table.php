<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tatap_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payer_wallet_id')->constrained('wallets');
            $table->foreignId('payee_wallet_id')->constrained('wallets');
            $table->decimal('amount', 12, 2);
            $table->enum('type', ['payment', 'topup', 'cashout'])->default('payment');
            $table->string('reference')->nullable();
            $table->enum('status', ['completed', 'failed', 'pending'])->default('completed');
            $table->timestamps();

            $table->index('payer_wallet_id');
            $table->index('payee_wallet_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tatap_transactions');
    }
};
