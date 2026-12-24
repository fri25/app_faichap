<?php

namespace App\Livewire\Client;

use App\Enums\PaymentMethod;
use App\Models\CustomerProfile;
use App\Models\DeliveryZone;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Compte client : profil (2e numéro, préférences, instructions habituelles) et adresses. */
#[Layout('layouts.client')]
#[Title('Mon compte')]
class AccountPage extends Component
{
    #[Url]
    public string $tab = 'profil';

    public string $name = '';

    public string $email = '';

    public string $secondPhone = '';

    /** @var list<string> */
    public array $foodPreferences = [];

    public string $deliveryInstructions = '';

    public string $preferredPayment = '';

    /** Canaux de notification choisis par le client (table notification_preferences). */
    public bool $notifyWhatsapp = true;

    public bool $notifySms = true;

    // Nouvelle adresse
    public string $addrLabel = 'Domicile';

    public ?int $addrZone = null;

    public string $addrLandmark = '';

    public string $addrDetails = '';

    public function mount(): void
    {
        $user = Auth::user();
        $profile = $user->customerProfile;
        $this->name = $user->name;
        $this->email = (string) $user->email;
        $this->secondPhone = $profile?->second_phone ? Phone::format($profile->second_phone) : '';
        $this->foodPreferences = $profile?->food_preferences ?? [];
        $this->deliveryInstructions = (string) $profile?->delivery_instructions;
        $this->preferredPayment = (string) $profile?->preferred_payment_method?->value;
        $this->addrZone = DeliveryZone::active()->value('id');

        $disabled = $user->notificationPreferences()->where('enabled', false)->pluck('channel')->map->value->all();
        $this->notifyWhatsapp = ! in_array('whatsapp', $disabled, true);
        $this->notifySms = ! in_array('sms', $disabled, true);
    }

    public function saveProfile(): void
    {
        $user = Auth::user();
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'secondPhone' => ['nullable', 'regex:/^[\d\s+().-]{8,20}$/'],
            'foodPreferences' => ['array'],
            'foodPreferences.*' => ['in:'.implode(',', CustomerProfile::FOOD_PREFERENCES)],
            'deliveryInstructions' => ['nullable', 'string', 'max:500'],
            'preferredPayment' => ['nullable', 'in:'.implode(',', PaymentMethod::values())],
        ], ['secondPhone.regex' => 'Numéro invalide.']);

        $user->update(['name' => $this->name, 'email' => $this->email ?: null]);
        CustomerProfile::updateOrCreate(['user_id' => $user->id], [
            'second_phone' => $this->secondPhone ? Phone::normalize($this->secondPhone) : null,
            'food_preferences' => array_values($this->foodPreferences),
            'delivery_instructions' => $this->deliveryInstructions ?: null,
            'preferred_payment_method' => $this->preferredPayment ?: null,
        ]);

        foreach (['whatsapp' => $this->notifyWhatsapp, 'sms' => $this->notifySms] as $channel => $enabled) {
            $user->notificationPreferences()->updateOrCreate(['channel' => $channel], ['enabled' => $enabled]);
        }

        $user->unsetRelation('customerProfile');
        $this->dispatch('toast', text: 'Profil enregistré');
    }

    public function addAddress(): void
    {
        $this->validate([
            'addrLabel' => ['required', 'string', 'max:50'],
            'addrZone' => ['required', 'exists:delivery_zones,id'],
            'addrLandmark' => ['required', 'string', 'max:255'],
            'addrDetails' => ['nullable', 'string', 'max:255'],
        ], [], ['addrLandmark' => 'repère', 'addrZone' => 'quartier']);

        $user = Auth::user();
        $user->addresses()->create([
            'label' => $this->addrLabel,
            'delivery_zone_id' => $this->addrZone,
            'landmark' => $this->addrLandmark,
            'details' => $this->addrDetails ?: null,
            'is_default' => ! $user->addresses()->exists(),
        ]);
        $this->reset('addrLandmark', 'addrDetails');
        $this->addrLabel = 'Bureau';
        $this->dispatch('toast', text: 'Adresse ajoutée');
    }

    public function makeDefault(int $id): void
    {
        $addresses = Auth::user()->addresses();
        abort_unless((clone $addresses)->whereKey($id)->exists(), 404);
        (clone $addresses)->update(['is_default' => false]);
        (clone $addresses)->whereKey($id)->update(['is_default' => true]);
    }

    public function deleteAddress(int $id): void
    {
        Auth::user()->addresses()->whereKey($id)->delete();
    }

    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return $this->redirectRoute('home', navigate: true);
    }

    public function render()
    {
        return view('livewire.client.account-page', [
            'addresses' => Auth::user()->addresses()->with('zone')->orderByDesc('is_default')->get(),
            'zones' => DeliveryZone::active()->get(),
            'preferences' => CustomerProfile::FOOD_PREFERENCES,
            'methods' => PaymentMethod::options(),
        ]);
    }
}
