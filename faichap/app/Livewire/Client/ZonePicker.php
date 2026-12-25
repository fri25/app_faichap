<?php

namespace App\Livewire\Client;

use App\Models\DeliveryZone;
use App\Support\ClientContext;
use Livewire\Attributes\On;
use Livewire\Component;

/** Choix du quartier de livraison (détermine le supplément de zone). */
class ZonePicker extends Component
{
    public ?int $zoneId = null;

    /** Présentation : « entete » (barre du haut) ou « accueil » (carte de recherche). */
    public string $variant = 'entete';

    public function mount(): void
    {
        $this->zoneId = ClientContext::zone()?->id;
    }

    /** Garde synchronisés les deux sélecteurs de l'accueil. */
    #[On('zone-changed')]
    public function sync(): void
    {
        $this->zoneId = ClientContext::zone()?->id;
    }

    public function updatedZoneId(int $value): void
    {
        ClientContext::setZone($value);
        $this->dispatch('zone-changed');
    }

    public function render()
    {
        return view('livewire.client.zone-picker', ['zones' => DeliveryZone::active()->get()]);
    }
}
