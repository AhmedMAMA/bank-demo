<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Le lien contient un jeton ; seule son empreinte est stockée.
            $table->string('public_token_hash', 64)
                ->nullable()
                ->unique();

            $table->timestamp('expires_at')->nullable();

            // Empêcher de soumettre deux demandes MTN pour cette tentative.
            $table->timestamp('submitted_at')->nullable();

            // Distinguer ces essais des encaissements réels.
            $table->boolean('is_simulated')->default(false);

            // Montant réellement envoyé au sandbox, distinct du panier.
            $table->decimal('provider_amount', 15, 2)->nullable();
            $table->char('provider_currency', 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['public_token_hash']);

            $table->dropColumn([
                'public_token_hash',
                'expires_at',
                'submitted_at',
                'is_simulated',
                'provider_amount',
                'provider_currency',
            ]);
        });
    }
};
