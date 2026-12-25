{{-- Fenêtre « Partager » des espaces partenaire et admin. Styles en ligne : ces espaces n'utilisent pas la feuille de style du site. --}}
<div x-data="partagePlat(@js($share->forScript()))" wire:key="partage-{{ $product->id }}">
    <div style="display: flex; gap: 1rem; align-items: center">
        <img src="{{ $share->cardUrl }}" alt="Carte à partager : {{ $product->name }}" width="1080" height="1920" x-ref="carte" x-on:load="preparer()"
             style="width: 8.5rem; height: auto; aspect-ratio: 9 / 16; flex: none; border-radius: .75rem; background: #2121a3">
        <div style="min-width: 0; font-size: .875rem; line-height: 1.5">
            <p style="white-space: pre-line; overflow-wrap: anywhere">{{ \Illuminate\Support\Str::beforeLast($share->text, "\n") }}</p>
            <a href="{{ $share->pageUrl }}" target="_blank" rel="noopener" style="font-weight: 700; overflow-wrap: anywhere; text-decoration: underline">{{ $share->displayUrl() }}</a>
        </div>
    </div>

    <div style="display: grid; gap: .5rem; margin-top: 1.25rem">
        <x-filament::button tag="a" :href="$share->whatsappUrl()" target="_blank" rel="noopener" x-on:click="partager($event)" color="success" size="lg" icon="heroicon-o-chat-bubble-left-ellipsis">
            Partager sur WhatsApp
        </x-filament::button>
        <div style="display: flex; flex-wrap: wrap; gap: .5rem">
            <x-filament::button color="gray" icon="heroicon-o-link" x-show="copiable" x-on:click="copier()" style="flex: 1 1 10rem">
                <span x-text="copie ? 'Lien copié' : 'Copier le lien'">Copier le lien</span>
            </x-filament::button>
            <x-filament::button tag="a" :href="$share->downloadUrl()" color="gray" icon="heroicon-o-arrow-down-tray" style="flex: 1 1 10rem">
                Garder l’image
            </x-filament::button>
        </div>
    </div>
    <p style="margin-top: .75rem; font-size: .75rem; line-height: 1.5; opacity: .7">Pour votre statut WhatsApp ou une story : gardez l’image, publiez-la, puis collez le lien en légende.</p>
</div>
