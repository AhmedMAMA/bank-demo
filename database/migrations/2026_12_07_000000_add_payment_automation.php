<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Stock physique inchangé pendant l'attente ; quantité réservée à part.
            $table->unsignedBigInteger('reserved_stock')->default(0);
        });
        Schema::table('payments', function (Blueprint $table) {
            // Permet de réafficher le même QR après un rechargement.
            $table->text('public_token_encrypted')->nullable();
            $table->timestamp('inventory_finalized_at')->nullable();
            $table->boolean('needs_review')->default(false);
        });
        Schema::create('payment_stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedBigInteger('quantity');
            $table->string('status', 20)->default('held'); // held, sold, released
            $table->timestamps();
            $table->unique(['payment_id', 'product_id']);
        });
    }

    public function down(): void
    {
        // Effectuer un rollback uniquement après réconciliation des réservations.
        Schema::dropIfExists('payment_stock_reservations');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['public_token_encrypted', 'inventory_finalized_at', 'needs_review']);
        });
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('reserved_stock'));
    }
};
