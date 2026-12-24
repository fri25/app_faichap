<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex items-center gap-3">
            <x-filament::button type="submit">Enregistrer</x-filament::button>
            <x-filament::link :href="route('partner', $this->partner())" target="_blank">Voir ma vitrine sur le site</x-filament::link>
        </div>
    </form>
</x-filament-panels::page>
