<?php

namespace App\Notifications\Channels;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/** Développement : le SMS est écrit dans le journal au lieu d'être envoyé. */
class LogSmsGateway implements SmsGateway
{
    public function send(string $phone, string $text, string $sender): string
    {
        // En production, écrire le message au journal y laisserait des codes de connexion et le ferait passer pour envoyé.
        if (app()->isProduction()) {
            throw new RuntimeException('Aucun agrégateur SMS n’est configuré.');
        }

        Log::info("[SMS {$sender} → {$phone}] {$text}");

        return 'log.'.Str::uuid();
    }
}
