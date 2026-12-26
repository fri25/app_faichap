<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserIsCourier;
use App\Models\User;
use App\Notifications\Channels\CloudApiWhatsAppClient;
use App\Notifications\Channels\LogSmsGateway;
use App\Notifications\Channels\LogWhatsAppClient;
use App\Notifications\Channels\SmsGateway;
use App\Notifications\Channels\WhatsAppClient;
use App\Services\Auth\NotificationOtpSender;
use App\Services\Auth\OtpSender;
use App\Services\Cart\Cart;
use App\Support\Roles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Codes OTP : WhatsApp (modèle authentication), SMS en repli.
        $this->app->bind(OtpSender::class, NotificationOtpSender::class);

        // Pilotes d'envoi : « log » en développement, fournisseurs réels en production.
        $this->app->bind(WhatsAppClient::class, fn () => match (config('faichap.notifications.whatsapp.driver')) {
            'cloud' => new CloudApiWhatsAppClient,
            default => new LogWhatsAppClient,
        });
        // Agrégateur SMS à choisir (point n°3) : journal en attendant.
        $this->app->bind(SmsGateway::class, LogSmsGateway::class);
        $this->app->scoped(Cart::class);
    }

    public function boot(): void
    {
        // Le super administrateur a tous les droits.
        Gate::before(fn (User $user) => $user->hasRole(Roles::SUPER_ADMIN) ? true : null);

        // Revérifier l'accès livreur à chaque requête Livewire (rafraîchissement, actions), pas seulement à l'ouverture.
        // Même chose pour un compte client désactivé.
        Livewire::addPersistentMiddleware([EnsureUserIsCourier::class, EnsureAccountIsActive::class]);

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        // En développement : signaler les attributs inexistants et les requêtes N+1.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());
    }
}
