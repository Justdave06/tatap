<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('card_number');
            $table->string('status')->default('active'); // active, blocked, disabled
            $table->timestamp('blocked_at')->nullable();
            $table->text('block_reason')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'card_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_cards');
    }
};
