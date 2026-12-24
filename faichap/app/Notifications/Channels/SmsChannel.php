<?php

namespace App\Notifications\Channels;

use App\Notifications\SmsSender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

/** Canal SMS direct (relance d'un partenaire, clients sans WhatsApp). */
class SmsChannel
{
    public function __construct(private SmsSender $sms) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $phone = $notifiable->routeNotificationFor('sms', $notification);
        if (blank($phone)) {
            return;
        }

        $this->sms->send($phone, $notification->toSms($notifiable)->text, $notification::class, $notifiable instanceof Model ? $notifiable : null);
    }
}
