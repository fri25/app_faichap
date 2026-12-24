{{-- Alerte sonore à chaque nouvelle commande + abonnement aux notifications push (section 4.6). --}}
<meta name="vapid-key" content="{{ config('webpush.vapid.public_key') }}">
<script src="/js/faichap-push.js"></script>
<div x-data="{
        latest: null, pending: 0, sound: false, push: window.FaiChap?.pushState() ?? 'unsupported', error: '', title: document.title, timer: null,
        async check() {
            try {
                const r = await fetch('{{ route('partner.alerts') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (! r.ok) return;
                const data = await r.json();
                if (this.latest !== null && data.latest > this.latest) { window.FaiChap.beep(); this.flash(); }
                this.latest = data.latest; this.pending = data.pending;
            } catch (e) {}
        },
        flash() {
            let n = 0; clearInterval(this.timer);
            this.timer = setInterval(() => { document.title = (n++ % 2) ? this.title : '🔔 Nouvelle commande'; if (n > 12) { clearInterval(this.timer); document.title = this.title } }, 800);
        },
        enable() {
            window.FaiChap.unlockSound(); this.sound = true;
            window.FaiChap.enablePush().then(() => this.push = 'granted').catch(e => this.error = e.message);
        },
     }"
     x-init="check(); setInterval(() => check(), 10000)"
     class="fixed right-4 bottom-4 z-50 max-w-xs">
    <div x-show="! sound" x-cloak class="rounded-xl bg-gray-900 p-4 text-sm text-white shadow-xl">
        <p class="font-bold">Alertes de nouvelles commandes</p>
        <p class="mt-1 text-gray-300">Activez le son et les notifications pour être prévenu immédiatement.</p>
        <button type="button" x-on:click="enable()" class="mt-3 w-full rounded-lg bg-amber-400 px-3 py-2 font-bold text-gray-900">Activer le son et les notifications</button>
        <p x-show="error" x-text="error" class="mt-2 text-xs text-amber-300"></p>
    </div>
</div>
