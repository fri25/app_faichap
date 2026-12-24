<?php

namespace App\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Models\NotificationLog;
use App\Notifications\Channels\SmsGateway;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/** Envoi d'un SMS avec trace dans notification_logs (canal le plus cher : secours uniquement). */
class SmsSender
{
    public function __construct(private SmsGateway $gateway) {}

    public function send(string $phone, string $text, string $notification, ?Model $notifiable = null, ?NotificationLog $fallbackOf = null): NotificationLog
    {
        $config = config('faichap.notifications.sms');
        $international = Phone::toInternational($phone);

        $log = NotificationLog::create([
            'notifiable_type' => $notifiable?->getMorphClass(),
            'notifiable_id' => $notifiable?->getKey(),
            'notification' => $notification,
            'channel' => NotificationChannel::Sms,
            'recipient' => $international,
            'status' => NotificationDeliveryStatus::EnFile,
            'estimated_cost' => $config['cost_xof'],
            'cost_currency' => 'XOF',
            'fallback_of_id' => $fallbackOf?->id,
        ]);

        try {
            $id = $this->gateway->send($international, mb_substr($text, 0, 459), $config['sender']);
            $log->update(['status' => NotificationDeliveryStatus::Envoyee, 'provider_message_id' => $id, 'sent_at' => now()]);
        } catch (Throwable $e) {
            $log->update(['status' => NotificationDeliveryStatus::Echouee, 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            report($e);
        }

        return $log;
    }
}
