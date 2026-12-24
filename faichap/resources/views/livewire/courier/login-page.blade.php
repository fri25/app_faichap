<div class="pt-8">
    <div class="card p-6">
        <h1 class="text-2xl font-extrabold">Espace livreur</h1>
        <p class="mt-1 text-sm text-gris">Connectez-vous avec le numéro enregistré par FaiChap.</p>
        @if ($step === 'phone')
            <form wire:submit="sendCode" class="mt-5">
                <label class="label" for="phone">Numéro de téléphone</label>
                <input id="phone" wire:model="phone" class="input" inputmode="tel" autocomplete="tel" placeholder="01 XX XX XX XX" autofocus>
                @error('phone') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                <button class="btn-primary mt-4 w-full py-3">Recevoir un code</button>
            </form>
        @else
            <form wire:submit="verify" class="mt-5">
                <p class="text-sm">Si ce numéro est celui d’un livreur FaiChap, un code vient d’être envoyé au <b>{{ $phone }}</b>.</p>
                @if ($devCode)
                    <p class="mt-2 rounded-xl bg-jaune-clair p-2 text-xs">Environnement de développement — code : <b>{{ $devCode }}</b></p>
                @endif
                <label class="label mt-4" for="code">Code reçu</label>
                <input id="code" wire:model="code" class="input text-center text-2xl tracking-[.5em]" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus>
                @error('code') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                <button class="btn-primary mt-4 w-full py-3">Valider</button>
                <button type="button" wire:click="changePhone" class="mt-3 w-full text-sm font-bold text-bleu">Changer de numéro</button>
            </form>
        @endif
    </div>
</div>
