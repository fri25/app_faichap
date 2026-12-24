<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alerte technique par email à l'équipe (échec de paiement, de synchronisation…). */
class StaffEmailAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $title, public string $body, public ?string $url = null)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('[FaiChap] '.$this->title)->greeting($this->title)->line($this->body);

        return $this->url ? $mail->action('Ouvrir dans l’administration', $this->url) : $mail;
    }
}
