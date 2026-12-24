<?php

namespace App\Notifications\Channels;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Développement : le SMS est écrit dans le journal au lieu d'être envoyé. */
class LogSmsGateway implements SmsGateway
{
    public function send(string $phone, string $text, string $sender): string
    {
        Log::info("[SMS {$sender} → {$phone}] {$text}");

        return 'log.'.Str::uuid();
    }
}
