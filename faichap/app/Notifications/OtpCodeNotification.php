<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\Messages\SmsMessage;
use App\Notifications\Messages\WhatsAppMessage;
use Illuminate\Notifications\Notification;

/** Code de connexion : modèle WhatsApp « authentication », SMS en repli (section 4.6). Envoyé immédiatement. */
class OtpCodeNotification extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return [WhatsAppChannel::class];
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        return new WhatsAppMessage('faichap_code_connexion', [$this->code], "Votre code FaiChap : {$this->code}. Ne le communiquez à personne.", 'authentication');
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage("Votre code FaiChap : {$this->code}. Ne le communiquez à personne.");
    }
}
