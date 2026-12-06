<?php

use App\Http\Controllers\CashPaymentController;
use App\Http\Controllers\MtnPaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ViewsControllers;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Routes réservées au caissier connecté.
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', [
        ViewsControllers::class,
        'dashboard',
    ])->name('dashboard');

    // Ajouter un produit au panier.
    Route::post('/add-btn/{produitId}', [
        ProductController::class,
        'addProduct',
    ])
        ->whereNumber('produitId')
        ->name('addproduct');

    // Retirer une ligne du panier.
    Route::delete('/cart/items/{itemId}', [
        ProductController::class,
        'removeItem',
    ])
        ->whereNumber('itemId')
        ->name('cart.items.destroy');

    Route::prefix('payment')->group(function () {

        // Enregistrer le paiement en espèces.
        Route::post('/cash', [
            CashPaymentController::class,
            'store',
        ])->name('payments.cash');

        // Chaque action MTN possède son propre compteur de requêtes.

        // Démarrer une tentative.
        Route::post('/mtn/start', [
            MtnPaymentController::class,
            'start',
        ])
            ->middleware('throttle:10,1,mtn-start:')
            ->name('mtn.start');

        // Retrouver la tentative en cours après rechargement.
        Route::get('/mtn/current', [
            MtnPaymentController::class,
            'current',
        ])
            ->middleware('throttle:30,1,mtn-current:')
            ->name('mtn.current');

        // Suivi automatique depuis la caisse.
        Route::get('/mtn/{paymentId}/status', [
            MtnPaymentController::class,
            'cashierStatus',
        ])
            ->whereNumber('paymentId')
            ->middleware('throttle:60,1,mtn-cashier-status:')
            ->name('mtn.cashier.status');
    });
});

// Le client accède au paiement avec le jeton du QR code,
// sans avoir besoin du compte du caissier.
Route::prefix('payer/mtn')->group(function () {

    // Afficher le formulaire sur le téléphone.
    Route::get('/{token}', [
        MtnPaymentController::class,
        'show',
    ])
        ->middleware('throttle:30,1,mtn-public-show:')
        ->name('mtn.public.show');

    // Envoyer la demande de paiement.
    Route::post('/{token}', [
        MtnPaymentController::class,
        'submit',
    ])
        ->middleware('throttle:5,1,mtn-public-submit:')
        ->name('mtn.public.submit');

    // Suivi automatique depuis le téléphone.
    Route::get('/{token}/status', [
        MtnPaymentController::class,
        'publicStatus',
    ])
        ->middleware('throttle:60,1,mtn-public-status:')
        ->name('mtn.public.status');
});

require __DIR__ . '/settings.php';
