<?php

namespace App\Notifications\Clients;

use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\Messages\SmsMessage;
use App\Notifications\Messages\WhatsAppMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use InvalidArgumentException;

/**
 * Message au client (WhatsApp, SMS en repli ou si le client a choisi le SMS).
 * Chaque événement correspond à un modèle WhatsApp « utility » à faire valider par Meta (liste : docs/modeles-whatsapp.md).
 * Règles Meta : le texte ne commence ni ne finit par une variable, et aucune variable n'est vide.
 *
 * nom du modèle = faichap_<événement>, variables {{1}}, {{2}}… dans l'ordre de VARIABLES.
 */
class ClientMessage extends Notification implements ShouldQueue
{
    use Queueable;

    /** Texte de chaque modèle (sert au journal, au SMS et de référence pour la validation Meta). */
    public const TEMPLATES = [
        'commande_confirmee' => 'Bonjour {name}, votre commande {ref} est confirmée par les restaurants. Suivez-la ici : {url} — FaiChap',
        'refus_partiel' => 'Bonjour {name}, {restaurant} ne peut pas préparer sa partie de la commande {ref} ({reason}). Le reste est maintenu, nouveau total : {total} FCFA. Suivi : {url} — FaiChap',
        'livreur_affecte' => 'Bonjour {name}, {courier} est votre livreur pour la commande {ref}. Suivi : {url} — FaiChap',
        'en_route' => 'Bonne nouvelle {name} : votre commande {ref} est en route ! {collect}Suivi : {url} — FaiChap',
        'livree' => 'Votre commande {ref} est livrée. Merci {name} et bon appétit ! — FaiChap',
        'annulee' => 'Bonjour {name}, votre commande {ref} a été annulée : {reason}. FaiChap vous contacte si un remboursement est nécessaire.',
        'paiement_confirme' => 'Paiement de {total} FCFA reçu pour la commande {ref}. Merci {name} !',
        'lien_suivi_course' => 'Bonjour {name}, FaiChap a créé votre course {ref}. Suivez-la ici : {url} — FaiChap',
    ];

    /** @param  array<string, string|int>  $vars */
    public function __construct(public string $event, public array $vars, public bool $preferSms = false)
    {
        if (! isset(self::TEMPLATES[$event])) {
            throw new InvalidArgumentException("Événement client inconnu : {$event}");
        }

        // Les envois partent après validation de la transaction en base.
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return [$this->preferSms ? SmsChannel::class : WhatsAppChannel::class];
    }

    public function text(): string
    {
        $text = self::TEMPLATES[$this->event];
        foreach ($this->vars as $key => $value) {
            $text = str_replace('{'.$key.'}', (string) $value, $text);
        }

        return trim(preg_replace('/\{[a-z]+\}/', '', $text));
    }

    /** Variables du modèle, dans l'ordre d'apparition dans le texte. */
    public function params(): array
    {
        preg_match_all('/\{([a-z]+)\}/', self::TEMPLATES[$this->event], $m);

        return array_map(fn ($key) => (string) ($this->vars[$key] ?? ''), $m[1]);
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        return new WhatsAppMessage('faichap_'.$this->event, $this->params(), $this->text());
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->text());
    }
}
