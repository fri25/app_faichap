<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Jobs\SendSmsIfWhatsAppUndelivered;
use App\Models\NotificationLog;
use App\Notifications\SmsSender;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;
use Throwable;

/**
 * Canal WhatsApp (Cloud API). Repli automatique par SMS :
 * immédiatement si l'envoi échoue, sinon après quelques minutes si Meta n'a pas confirmé la délivrance.
 */
class WhatsAppChannel
{
    public function __construct(private WhatsAppClient $client, private SmsSender $sms) {}

    public function send(object $notifiable, Notification $notification): ?NotificationLog
    {
        $phone = $notifiable->routeNotificationFor('whatsapp', $notification);
        if (blank($phone)) {
            return null;
        }

        $message = $notification->toWhatsApp($notifiable);
        $config = config('faichap.notifications.whatsapp');
        $model = $notifiable instanceof Model ? $notifiable : null;

        $log = NotificationLog::create([
            'notifiable_type' => $model?->getMorphClass(),
            'notifiable_id' => $model?->getKey(),
            'notification' => $notification::class,
            'channel' => NotificationChannel::Whatsapp,
            'recipient' => Phone::toInternational($phone),
            'fallback_text' => $message->text,
            'status' => NotificationDeliveryStatus::EnFile,
            'estimated_cost' => $config['cost_usd'][$message->category] ?? 0,
            'cost_currency' => 'USD',
        ]);

        try {
            $id = $this->client->send($log->recipient, $message);
            $log->update(['status' => NotificationDeliveryStatus::Envoyee, 'provider_message_id' => $id, 'sent_at' => now()]);

            SendSmsIfWhatsAppUndelivered::dispatch($log->id)
                ->delay(now()->addMinutes($config['fallback_after_minutes']));
        } catch (Throwable $e) {
            $log->update(['status' => NotificationDeliveryStatus::Echouee, 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            report($e);
            $this->sms->send($phone, $message->text, $notification::class, $model, $log);
        }

        return $log;
    }
}
