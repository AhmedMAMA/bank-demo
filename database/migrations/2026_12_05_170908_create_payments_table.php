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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->string('reference')->unique();

            $table->enum('method', [
                'cash',
                'card',
                'mobile_money',
            ]);

            $table->enum('channel', [
                'cash_register',
                'tpe',
                'web_qr',
            ]);

            $table->string('provider')->nullable();
            $table->string('provider_reference')->nullable();

            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('XOF');

            $table->enum('status', [
                'pending',
                'succeeded',
                'failed',
                'cancelled',
                'expired',
            ])->default('pending');

            $table->unsignedBigInteger('cash_received_amount')->nullable();
            $table->unsignedBigInteger('change_amount')->nullable();

            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->unique(['provider', 'provider_reference']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
