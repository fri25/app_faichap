<?php

namespace App\Livewire\Courier;

use Livewire\Component;

/** « En service » : indique à FaiChap si le livreur peut recevoir des courses. */
class AvailabilityToggle extends Component
{
    public bool $available = false;

    public function mount(): void
    {
        $this->available = (bool) auth()->user()->courier?->is_available;
    }

    public function toggle(): void
    {
        $courier = auth()->user()->courier;
        abort_if($courier === null, 403);

        $courier->update(['is_available' => ! $courier->is_available]);
        $this->available = $courier->is_available;
        $this->dispatch('toast', text: $this->available ? 'Vous êtes en service' : 'Vous êtes hors service');
    }

    public function render()
    {
        return <<<'BLADE'
        <button wire:click="toggle" class="flex items-center gap-2 rounded-full bg-white/10 py-1 pr-3 pl-1 text-xs font-bold">
            <span @class(['relative h-5 w-9 rounded-full transition', 'bg-vert' => $available, 'bg-white/30' => ! $available])>
                <span @class(['absolute top-0.5 size-4 rounded-full bg-white transition-all', 'left-4.5' => $available, 'left-0.5' => ! $available])></span>
            </span>
            {{ $available ? 'En service' : 'Hors service' }}
        </button>
        BLADE;
    }
}
