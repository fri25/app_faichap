<?php

namespace App\Livewire\Client;

use App\Models\TermsVersion;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Conditions générales')]
class TermsPage extends Component
{
    public function render()
    {
        return view('livewire.client.terms-page', ['terms' => TermsVersion::current()]);
    }
}
