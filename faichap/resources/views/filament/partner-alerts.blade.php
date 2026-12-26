{{-- Alerte sonore à chaque nouvelle commande + abonnement aux notifications push (section 4.6). --}}
<meta name="vapid-key" content="{{ config('webpush.vapid.public_key') }}">
<script src="/js/faichap-push.js"></script>
<div x-data="{
        latest: null, sound: false, push: window.FaiChap?.pushState() ?? 'unsupported', later: sessionStorage.getItem('alertes-plus-tard') === '1', error: '', title: document.title, timer: null,
        async check() {
            try {
                const r = await fetch('{{ route('partner.alerts') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (! r.ok) return;
                const data = await r.json();
                if (this.latest !== null && data.latest > this.latest) { window.FaiChap.beep(); this.flash(); }
                this.latest = data.latest;
            } catch (e) {}
        },
        flash() {
            let n = 0; clearInterval(this.timer);
            this.timer = setInterval(() => { document.title = (n++ % 2) ? this.title : 'Nouvelle commande'; if (n > 12) { clearInterval(this.timer); document.title = this.title } }, 800);
        },
        unlock() { window.FaiChap?.unlockSound(); this.sound = true },
        enable() {
            this.unlock();
            window.FaiChap.enablePush().then(() => this.push = 'granted').catch(e => this.error = e.message);
        },
        postpone() { this.later = true; sessionStorage.setItem('alertes-plus-tard', '1') },
     }"
     x-init="check(); setInterval(() => check(), 10000)"
     x-on:pointerdown.window.once="unlock()"
     class="pointer-events-none fixed inset-x-3 bottom-3 z-20 flex justify-end sm:inset-x-auto sm:right-5 sm:bottom-5">
    {{-- Première visite : autoriser les notifications. --}}
    <section x-show="push !== 'granted' && ! later" x-cloak aria-label="Alertes de nouvelles commandes" class="pointer-events-auto w-full rounded-3xl bg-bleu-fonce p-5 text-white shadow-barre sm:w-80">
        <h2 class="titre-carte">Ne manquez aucune commande</h2>
        <p class="mt-1 text-sm text-white/80">Cet appareil sonne dès qu’un client commande chez vous, même si la page est fermée.</p>
        <button type="button" x-on:click="enable()" class="mt-4 w-full cursor-pointer rounded-full bg-jaune px-4 py-3 font-bold text-encre hover:brightness-95">Activer les alertes</button>
        <button type="button" x-on:click="postpone()" class="mt-1 w-full cursor-pointer rounded-full px-4 py-2 text-sm font-bold text-white/80 hover:text-white">Plus tard</button>
        <p x-show="error" x-text="error" role="alert" class="mt-2 text-sm font-bold text-jaune"></p>
    </section>
    {{-- Ensuite : les navigateurs coupent le son tant qu'on n'a pas touché la page. --}}
    <button type="button" x-show="! sound && (push === 'granted' || later)" x-cloak x-on:click="unlock()"
            class="pointer-events-auto flex cursor-pointer items-center gap-2 rounded-full bg-bleu-fonce px-4 py-3 text-sm font-bold text-white shadow-barre">
        <x-filament::icon icon="heroicon-o-speaker-x-mark" class="size-5 text-jaune" />Touchez pour activer le son
    </button>
</div>
