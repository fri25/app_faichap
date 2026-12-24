<?php

namespace App\Jobs;

use App\Enums\NotificationDeliveryStatus;
use App\Models\NotificationLog;
use App\Notifications\SmsSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Repli automatique (section 4.6) : WhatsApp non délivré après le délai → SMS. */
class SendSmsIfWhatsAppUndelivered implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $logId) {}

    public function handle(SmsSender $sms): void
    {
        $log = NotificationLog::find($this->logId);

        // Délivré ou lu : rien à faire. Déjà replié (échec immédiat) : pas de doublon.
        if ($log === null
            || in_array($log->status, [NotificationDeliveryStatus::Delivree, NotificationDeliveryStatus::Lue], true)
            || blank($log->fallback_text)
            || NotificationLog::where('fallback_of_id', $log->id)->exists()) {
            return;
        }

        $sms->send($log->recipient, $log->fallback_text, $log->notification, $log->notifiable, $log);
    }
}
