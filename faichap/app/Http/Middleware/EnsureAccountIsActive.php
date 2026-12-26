<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Un compte désactivé par FaiChap est déconnecté aussitôt, même si sa session était restée ouverte. */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null || $request->user()->is_active) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        abort_if($request->expectsJson() && ! $request->hasHeader('X-Livewire'), 403, 'Compte désactivé.');

        return redirect()->route('login');
    }
}
