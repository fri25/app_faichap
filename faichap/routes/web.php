<?php

use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ShareCardController;
use App\Livewire\Client;
use App\Livewire\Courier\HistoryPage;
use App\Livewire\Courier\LoginPage;
use App\Livewire\Courier\TourPage;
use App\Models\SubOrder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

/*
| Espace client (Blade + Livewire, PWA) — commande possible sans compte.
*/
Route::get('/', Client\Home::class)->name('home');
Route::get('/r/{partner:slug}', Client\PartnerPage::class)->name('partner');
Route::get('/r/{partner:slug}/{product:slug}', Client\ProductPage::class)->scopeBindings()->name('product');

// Carte de partage 9:16 (section 4.5).
Route::get('/r/{partner:slug}/{product:slug}/carte.jpg', ShareCardController::class)
    ->scopeBindings()->middleware('throttle:120,1')->name('product.card');
// Aperçu horizontal affiché par WhatsApp et Facebook quand on envoie le lien du plat.
Route::get('/r/{partner:slug}/{product:slug}/apercu.jpg', ShareCardController::class)
    ->defaults('format', 'apercu')->scopeBindings()->middleware('throttle:120,1')->name('product.preview');
Route::get('/panier', Client\CartPage::class)->name('cart');
Route::get('/commandes', Client\OrdersPage::class)->name('orders');
Route::get('/conditions-generales', Client\TermsPage::class)->name('terms');

// Lien de suivi sans inscription (section 4.4) — limité contre l'énumération des jetons.
Route::get('/suivi/{token}', Client\TrackingPage::class)
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->middleware('throttle:60,1')
    ->name('suivi');

Route::get('/connexion', Client\LoginPage::class)->middleware('throttle:30,1')->name('login');
Route::get('/compte', Client\AccountPage::class)->middleware(['auth', 'active'])->name('account');

/*
| Espace livreur (PWA mobile).
*/
Route::prefix('livreur')->name('livreur.')->group(function () {
    Route::get('/connexion', LoginPage::class)->middleware('throttle:30,1')->name('login');
    Route::middleware('courier')->group(function () {
        Route::get('/', TourPage::class)->name('tour');
        Route::get('/historique', HistoryPage::class)->name('history');
    });
});

Route::post('/livreur/deconnexion', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('livreur.login');
})->middleware('auth')->name('livreur.logout');

/*
| Notifications push et alertes (partenaires, livreurs).
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/push/abonnement', [PushSubscriptionController::class, 'store'])->middleware('throttle:20,1')->name('push.subscribe');
    Route::delete('/push/abonnement', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    // Compteur des commandes en attente, pour l'alerte sonore du tableau de bord partenaire.
    Route::get('/partenaire-alertes', function () {
        // Mêmes conditions que l'espace restaurant : un partenaire suspendu ne suit plus les commandes.
        abort_unless(auth()->user()->canAccessPanel(Filament::getPanel('partenaire')), 403);
        $pending = SubOrder::where('partner_id', auth()->user()->partner_id)->awaitingAnswer();

        return response()->json(['pending' => (clone $pending)->count(), 'latest' => (int) (clone $pending)->max('id')]);
    })->middleware('throttle:120,1')->name('partner.alerts');
});
