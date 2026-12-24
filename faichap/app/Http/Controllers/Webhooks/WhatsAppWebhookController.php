<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendSmsIfWhatsAppUndelivered;
use App\Models\NotificationLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Webhook WhatsApp Cloud API : statuts de livraison (sent, delivered, read, failed).
 * Les requêtes sont authentifiées par la signature X-Hub-Signature-256 (secret de l'application Meta).
 */
class WhatsAppWebhookController extends Controller
{
    /** Vérification de l'abonnement (GET avec hub.challenge). */
    public function verify(Request $request): Response
    {
        $expected = config('faichap.notifications.whatsapp.verify_token');

        abort_unless(
            $expected && $request->query('hub_mode') === 'subscribe' && hash_equals($expected, (string) $request->query('hub_verify_token')),
            403,
        );

        return response((string) $request->query('hub_challenge'), 200);
    }

    public function handle(Request $request): Response
    {
        $secret = (string) config('faichap.notifications.whatsapp.app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256');

        abort_unless($secret !== '' && hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature), 403);

        $map = [
            'sent' => NotificationDeliveryStatus::Envoyee,
            'delivered' => NotificationDeliveryStatus::Delivree,
            'read' => NotificationDeliveryStatus::Lue,
            'failed' => NotificationDeliveryStatus::Echouee,
        ];
        $rank = ['en_file' => 0, 'envoyee' => 1, 'delivree' => 2, 'lue' => 3, 'echouee' => 4];

        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['statuses'] ?? []) as $status) {
                    $new = $map[$status['status'] ?? ''] ?? null;
                    $log = $new ? NotificationLog::where('channel', NotificationChannel::Whatsapp)->where('provider_message_id', $status['id'] ?? '')->first() : null;

                    // Les statuts peuvent arriver dans le désordre : on ne revient jamais en arrière.
                    if ($log === null || $rank[$new->value] <= $rank[$log->status->value]) {
                        continue;
                    }

                    $log->update([
                        'status' => $new,
                        'delivered_at' => in_array($new, [NotificationDeliveryStatus::Delivree, NotificationDeliveryStatus::Lue], true) ? ($log->delivered_at ?? now()) : $log->delivered_at,
                        'error' => $new === NotificationDeliveryStatus::Echouee ? mb_substr(json_encode($status['errors'] ?? []), 0, 1000) : $log->error,
                    ]);

                    // Échec confirmé par Meta : repli SMS sans attendre.
                    if ($new === NotificationDeliveryStatus::Echouee) {
                        SendSmsIfWhatsAppUndelivered::dispatch($log->id);
                    }
                }
            }
        }

        return response('', 200);
    }
}
