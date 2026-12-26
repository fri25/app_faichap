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
        <button wire:click="toggle" role="switch" aria-checked="{{ $available ? 'true' : 'false' }}" @class(['flex min-h-11 cursor-pointer items-center gap-2 rounded-full pr-4 pl-2 text-sm font-bold transition', 'bg-white text-vert' => $available, 'bg-white/15' => ! $available])>
            <span @class(['relative h-6 w-10 rounded-full transition', 'bg-vert' => $available, 'bg-white/30' => ! $available])>
                <span @class(['absolute top-0.5 size-5 rounded-full bg-white transition-all', 'left-4.5' => $available, 'left-0.5' => ! $available])></span>
            </span>
            {{ $available ? 'En service' : 'Hors service' }}
        </button>
        BLADE;
    }
}
