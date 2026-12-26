<?php

namespace App\Notifications\Channels;

use App\Notifications\Messages\WhatsAppMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/** Développement : le message est écrit dans le journal au lieu d'être envoyé. */
class LogWhatsAppClient implements WhatsAppClient
{
    public function send(string $phone, WhatsAppMessage $message): string
    {
        // En production, écrire le message au journal y laisserait des codes de connexion et le ferait passer pour envoyé.
        if (app()->isProduction()) {
            throw new RuntimeException('WhatsApp n’est pas configuré (WHATSAPP_DRIVER=cloud).');
        }

        Log::info("[WhatsApp → {$phone}] ({$message->template}) {$message->text}");

        return 'log.'.Str::uuid();
    }
}
