<?php

namespace App\Notifications\Channels;

/** Agrégateur SMS (fournisseur à choisir, point n°3) : renvoie l'identifiant du message. */
interface SmsGateway
{
    public function send(string $phone, string $text, string $sender): string;
}
