<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\StaffEmailAlert;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * Alerte « dans le site » (cloche) pour l'équipe FaiChap (section 4.7).
 * Envoyée aux profils qui ont accès au module concerné.
 */
final class StaffAlert
{
    public static function send(string $title, string $body, string $module = 'commandes', ?string $url = null, string $color = 'warning', bool $email = false): void
    {
        $roles = array_merge([Roles::SUPER_ADMIN], Roles::MODULES[$module] ?? []);
        $users = User::role($roles)->where('is_active', true)->get();

        if ($users->isEmpty()) {
            return;
        }

        $notification = Notification::make()->title($title)->body($body)->color($color)->icon('heroicon-o-bell-alert');

        if ($url) {
            $notification->actions([Action::make('open')->label('Ouvrir')->url($url)->markAsRead()]);
        }

        $notification->sendToDatabase($users);

        // Échecs (paiement, synchronisation) : également par email (section 4.6).
        if ($email) {
            \Illuminate\Support\Facades\Notification::send(
                $users->filter(fn (User $u) => filled($u->email)),
                new StaffEmailAlert($title, $body, $url),
            );
        }
    }
}
