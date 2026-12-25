<div>
    <x-client.entete titre="Connexion" scene="equipe" largeur="max-w-3xl" />
    <div class="relative mx-auto -mt-6 max-w-md px-4">
    <div class="card rounded-3xl p-6">
        <p class="text-sm text-gris">Avec votre numéro de téléphone, sans mot de passe. Vous pouvez aussi commander sans compte.</p>

        @if ($step === 'phone')
            <form wire:submit="sendCode" class="mt-5">
                <label class="label" for="phone">Numéro de téléphone</label>
                <input id="phone" wire:model="phone" class="input" inputmode="tel" autocomplete="tel" placeholder="01 XX XX XX XX" autofocus>
                @error('phone') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                <button class="btn-primary mt-4 w-full rounded-full py-3.5">Recevoir un code</button>
            </form>
        @elseif ($step === 'code')
            <form wire:submit="verify" class="mt-5">
                <p class="text-sm">Code envoyé au <b>{{ $phone }}</b> par WhatsApp ou SMS.</p>
                @if ($devCode)
                    <p class="mt-2 rounded-xl bg-jaune-clair p-2 text-xs">Environnement de développement — code : <b>{{ $devCode }}</b></p>
                @endif
                <label class="label mt-4" for="code">Code reçu</label>
                <input id="code" wire:model="code" class="input text-center text-2xl tracking-[.5em]" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus>
                @error('code') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                <button class="btn-primary mt-4 w-full rounded-full py-3.5">Valider</button>
                <button type="button" wire:click="changePhone" class="mt-3 w-full text-sm font-bold text-bleu">Changer de numéro</button>
            </form>
        @else
            <form wire:submit="register" class="mt-5">
                <p class="text-sm">Bienvenue ! Comment vous appelez-vous ?</p>
                <label class="label mt-4" for="name">Nom</label>
                <input id="name" wire:model="name" class="input" autocomplete="name" autofocus>
                @error('name') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                <button class="btn-primary mt-4 w-full rounded-full py-3.5">Créer mon compte</button>
            </form>
        @endif
    </div>
    </div>
</div>
