<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Relance SMS d'un partenaire qui ne répond pas à une commande (section 4.6). */
class PartnerReminderSms extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $reference, public int $minutes) {}

    public function via(object $notifiable): array
    {
        return [SmsChannel::class];
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage("FaiChap : la commande {$this->reference} attend votre réponse depuis {$this->minutes} min. Acceptez-la ou refusez-la dans votre espace partenaire.");
    }
}
