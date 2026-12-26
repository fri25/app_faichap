<?php

namespace App\Livewire\Client;

use App\Enums\PaymentMethod;
use App\Exceptions\WorkflowException;
use App\Models\Address;
use App\Models\DeliveryZone;
use App\Models\TermsVersion;
use App\Services\Cart\Cart;
use App\Services\OrderPlacement;
use App\Support\ClientContext;
use App\Support\Phone;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Panier multi-restaurants et validation de la commande (avec ou sans compte). */
#[Layout('layouts.client')]
#[Title('Mon panier')]
class CartPage extends Component
{
    public string $customerName = '';

    public string $customerPhone = '';

    public ?int $zoneId = null;

    public string $landmark = '';

    public string $addressDetails = '';

    public string $instructions = '';

    public ?float $latitude = null;

    public ?float $longitude = null;

    public string $paymentMethod = 'mtn_momo';

    public bool $acceptTerms = false;

    public bool $saveAddress = true;

    public ?int $addressId = null;

    public function mount(): void
    {
        $this->zoneId = ClientContext::zone()?->id;
        $user = auth()->user();

        if ($user) {
            $this->customerName = $user->name;
            $this->customerPhone = Phone::format($user->phone);
            $profile = $user->customerProfile;
            $this->instructions = (string) ($profile?->delivery_instructions ?? '');
            $this->paymentMethod = $profile?->preferred_payment_method?->value ?? $this->paymentMethod;
            $address = $user->addresses()->orderByDesc('is_default')->first();
            if ($address) {
                $this->pickAddress($address->id);
            }
        }
    }

    #[On('zone-changed')]
    public function syncZone(): void
    {
        $this->zoneId = ClientContext::zone()?->id;
    }

    public function updatedZoneId(?int $value): void
    {
        if ($value) {
            ClientContext::setZone($value);
        }
    }

    /** Adresse enregistrée du client connecté. */
    public function pickAddress(?int $id): void
    {
        $this->addressId = $id;
        $address = $id ? Address::where('user_id', auth()->id())->find($id) : null;

        if ($address) {
            $this->zoneId = $address->delivery_zone_id ?? $this->zoneId;
            $this->landmark = (string) $address->landmark;
            $this->addressDetails = (string) $address->details;
            $this->latitude = $address->latitude;
            $this->longitude = $address->longitude;
            if ($this->zoneId) {
                ClientContext::setZone($this->zoneId);
            }
        }
    }

    public function updatedAddressId(?int $value): void
    {
        $this->pickAddress($value ?: null);
    }

    public function increment(int $productId): void
    {
        $cart = app(Cart::class);
        $cart->setQuantity($productId, ($cart->raw()[$productId]['qty'] ?? 0) + 1);
        $this->dispatch('cart-updated');
    }

    public function decrement(int $productId): void
    {
        $cart = app(Cart::class);
        $cart->setQuantity($productId, ($cart->raw()[$productId]['qty'] ?? 0) - 1);
        $this->dispatch('cart-updated');
    }

    public function remove(int $productId): void
    {
        app(Cart::class)->remove($productId);
        $this->dispatch('cart-updated');
    }

    public function setPosition(float $lat, float $lng): void
    {
        // Bornes larges autour du Bénin : protège contre des valeurs absurdes.
        if ($lat > 5 && $lat < 13 && $lng > 0 && $lng < 4) {
            $this->latitude = round($lat, 7);
            $this->longitude = round($lng, 7);
        }
    }

    public function clearPosition(): void
    {
        $this->latitude = $this->longitude = null;
    }

    public function placeOrder(OrderPlacement $placement)
    {
        $this->validate([
            'customerName' => ['required', 'string', 'max:100'],
            'customerPhone' => ['required', 'string', 'regex:/^[\d\s+().-]{8,20}$/'],
            'zoneId' => ['required', 'integer'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'addressDetails' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:5,13'],
            'longitude' => ['nullable', 'numeric', 'between:0,4'],
            'paymentMethod' => ['required', 'in:'.implode(',', PaymentMethod::values())],
            'acceptTerms' => [TermsVersion::current() ? 'accepted' : 'nullable'],
        ], [
            'customerPhone.regex' => 'Numéro de téléphone invalide.',
            'acceptTerms.accepted' => 'Veuillez accepter les conditions générales.',
        ], [
            'customerName' => 'nom', 'customerPhone' => 'téléphone', 'zoneId' => 'quartier',
        ]);

        $key = 'place-order:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('order', 'Trop de commandes en peu de temps. Réessayez dans quelques minutes.');

            return null;
        }
        RateLimiter::hit($key, 600);

        try {
            $order = $placement->place([
                'customer_name' => $this->customerName,
                'customer_phone' => $this->customerPhone,
                'delivery_zone_id' => $this->zoneId,
                'landmark' => $this->landmark ?: null,
                'address_details' => $this->addressDetails ?: null,
                'delivery_instructions' => $this->instructions ?: null,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'payment_method' => $this->paymentMethod,
                'accept_terms' => $this->acceptTerms,
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ], auth()->user());
        } catch (WorkflowException $e) {
            $this->addError('order', $e->getMessage());

            return null;
        }

        // Client connecté : mémoriser l'adresse si elle est nouvelle.
        if (auth()->check() && $this->saveAddress && $this->addressId === null) {
            auth()->user()->addresses()->create([
                'label' => auth()->user()->addresses()->exists() ? 'Autre adresse' : 'Domicile',
                'delivery_zone_id' => $this->zoneId,
                'landmark' => $this->landmark ?: null,
                'details' => $this->addressDetails ?: null,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'is_default' => ! auth()->user()->addresses()->exists(),
            ]);
        }

        ClientContext::rememberOrder($order);
        $this->dispatch('cart-updated');

        return $this->redirectRoute('suivi', ['token' => $order->trackingLink->token], navigate: true);
    }

    public function render(Cart $cart)
    {
        $zone = $this->zoneId ? DeliveryZone::active()->find($this->zoneId) : null;

        return view('livewire.client.cart-page', [
            'groups' => $cart->groups(),
            'summary' => $cart->summary($zone),
            'zones' => DeliveryZone::active()->get(),
            'methods' => PaymentMethod::options(),
            'terms' => TermsVersion::current(),
            'addresses' => auth()->user()?->addresses()->with('zone')->get() ?? collect(),
        ]);
    }
}
