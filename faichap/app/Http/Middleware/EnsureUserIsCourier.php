<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Espace livreur : réservé aux comptes rattachés à un livreur actif. */
class EnsureUserIsCourier
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('livreur.login'));
        }

        if (! $user->is_active || ! $user->courier?->is_active) {
            // Page déjà ouverte (compte changé dans un autre onglet, livreur désactivé) : retour à la connexion.
            if ($request->hasHeader('X-Livewire')) {
                return redirect()->route('livreur.login');
            }

            abort(403, 'Cet espace est réservé aux livreurs FaiChap actifs.');
        }

        return $next($request);
    }
}
