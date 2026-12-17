<?php

namespace App\Console\Commands;

use App\Enums\SubOrderStatus;
use App\Events\PartnerResponseOverdue;
use App\Models\Setting;
use App\Models\SubOrder;
use App\Support\StaffAlert;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Alerte FaiChap si un partenaire ne répond pas à une commande dans le délai configuré (section 4.7).
 * Planifiée chaque minute ; une seule alerte par sous-commande.
 */
#[Signature('faichap:check-partner-responses')]
#[Description('Alerte FaiChap des commandes restées sans réponse d’un partenaire')]
class CheckPartnerResponses extends Command
{
    public function handle(): int
    {
        $minutes = (int) Setting::get('partner_response_minutes', 10);

        $overdue = SubOrder::with(['order', 'partner'])
            ->where('status', SubOrderStatus::EnAttente)
            ->where('created_at', '<=', now()->subMinutes($minutes))
            ->whereHas('order', fn ($q) => $q->whereNull('cancelled_at'))
            ->get();

        $alerted = 0;
        foreach ($overdue as $sub) {
            // add() n'écrit que si la clé n'existe pas : protège contre les alertes en double.
            if (! Cache::add("partner-overdue-alert:{$sub->id}", true, now()->addDay())) {
                continue;
            }

            PartnerResponseOverdue::dispatch($sub);
            StaffAlert::send(
                "{$sub->partner->name} ne répond pas",
                "Commande {$sub->order->reference} en attente depuis plus de {$minutes} min.",
                url: url('/admin/orders/'.$sub->order_id),
                color: 'danger',
            );
            $alerted++;
        }

        $this->info("{$alerted} alerte(s) envoyée(s).");

        return self::SUCCESS;
    }
}
