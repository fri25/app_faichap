<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Suivi de votre {{ $order ? 'commande' : 'course' }} — FaiChap</title>
    <style>
        :root { --bleu:#2121a3; --jaune:#fec200; --vert:#1c8a4c; --rouge:#c3161c; --gris:#5f6078; --ligne:#e3e3ee; --fond:#f6f6fb; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--fond); color: #14142b; font-size: 15px; line-height: 1.45; }
        .wrap { max-width: 560px; margin: 0 auto; padding: 20px 16px 40px; }
        header { background: var(--bleu); color: #fff; padding: 18px 16px; }
        header b { font-size: 20px; font-style: italic; }
        .card { background: #fff; border: 1px solid var(--ligne); border-radius: 18px; padding: 18px; margin-top: 16px; }
        .muted { color: var(--gris); font-size: 13px; }
        h1 { font-size: 22px; margin-top: 4px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-weight: 700; font-size: 13px; background: #fff5cc; }
        .badge.ok { background: #e1f4e9; color: var(--vert); } .badge.ko { background: #fbe6e7; color: var(--rouge); }
        ol { list-style: none; margin-top: 14px; }
        li { display: flex; gap: 12px; padding: 8px 0; color: #9a9bb0; }
        li .dot { width: 26px; height: 26px; border-radius: 50%; border: 2px solid var(--ligne); display: grid; place-items: center; font-size: 12px; font-weight: 700; flex: none; }
        li.done { color: #14142b; } li.done .dot { background: var(--vert); border-color: var(--vert); color: #fff; }
        li.cur { color: var(--bleu); font-weight: 700; } li.cur .dot { border-color: var(--bleu); background: var(--bleu); color: #fff; }
        .row { display: flex; justify-content: space-between; gap: 10px; padding: 4px 0; }
    </style>
</head>
<body>
<header><b>FaiChap</b> <span class="muted" style="color:#d8d8f5">· Moins d’attente, plus de temps.</span></header>
<main class="wrap">
    @if ($order)
        <div class="card">
            <div class="muted">COMMANDE</div>
            <h1>{{ $order->reference }}</h1>
            <p style="margin-top:8px">
                <span class="badge {{ $order->status->value === 'terminee' ? 'ok' : ($order->status->value === 'annulee' ? 'ko' : '') }}">{{ $order->status->getLabel() }}</span>
            </p>
            @if ($order->status->value !== 'annulee')
                <ol>
                    @foreach ($steps as $i => $step)
                        <li class="{{ $i < $currentIndex ? 'done' : ($i === $currentIndex ? 'cur' : '') }}">
                            <span class="dot">{{ $i < $currentIndex ? '✓' : $i + 1 }}</span>
                            <span>{{ $step->getLabel() }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
        <div class="card">
            <b>Restaurants</b>
            @foreach ($order->subOrders as $sub)
                <div class="row"><span>{{ $sub->partner->name }}</span><span class="muted">{{ $sub->status->getLabel() }}</span></div>
            @endforeach
        </div>
    @elseif ($delivery)
        <div class="card">
            <div class="muted">COURSE</div>
            <h1>{{ $delivery->reference }}</h1>
            <p style="margin-top:8px"><span class="badge {{ $delivery->status->value === 'livree' ? 'ok' : '' }}">{{ $delivery->status->getLabel() }}</span></p>
            <ol>
                @foreach ($delivery->stops as $stop)
                    <li class="{{ $stop->status->value === 'faite' ? 'done' : '' }}">
                        <span class="dot">{{ $stop->status->value === 'faite' ? '✓' : $stop->sequence }}</span>
                        <span>{{ $stop->type->getLabel() }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
    <p class="muted" style="margin-top:16px">Une question ? Contactez FaiChap par WhatsApp ou par téléphone.</p>
</main>
</body>
</html>
