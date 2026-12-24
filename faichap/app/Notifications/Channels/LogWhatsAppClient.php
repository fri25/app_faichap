<?php

namespace App\Notifications\Channels;

use App\Notifications\Messages\WhatsAppMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Développement : le message est écrit dans le journal au lieu d'être envoyé. */
class LogWhatsAppClient implements WhatsAppClient
{
    public function send(string $phone, WhatsAppMessage $message): string
    {
        Log::info("[WhatsApp → {$phone}] ({$message->template}) {$message->text}");

        return 'log.'.Str::uuid();
    }
}
