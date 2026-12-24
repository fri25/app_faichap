<?php

namespace App\Notifications\Messages;

/**
 * Message WhatsApp basé sur un modèle validé par Meta (obligatoire hors fenêtre de conversation).
 * Le texte complet sert au journal et au repli SMS.
 */
final class WhatsAppMessage
{
    /** @param  list<string>  $params  variables {{1}}, {{2}}… du corps du modèle */
    public function __construct(
        public readonly string $template,
        public readonly array $params,
        public readonly string $text,
        public readonly string $category = 'utility', // utility | authentication
    ) {}
}
