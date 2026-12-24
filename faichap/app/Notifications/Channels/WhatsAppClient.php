<?php

namespace App\Notifications\Channels;

use App\Notifications\Messages\WhatsAppMessage;

/** Envoi d'un message WhatsApp ; renvoie l'identifiant du message chez le fournisseur. */
interface WhatsAppClient
{
    public function send(string $phone, WhatsAppMessage $message): string;
}
