<?php

namespace App\Livewire\Client;

use App\Exceptions\WorkflowException;
use App\Models\Order;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Connexion client par téléphone + code à usage unique (section 5).
 * Un numéro inconnu crée un compte rapide (nom demandé après vérification).
 */
#[Layout('layouts.client')]
#[Title('Connexion')]
class LoginPage extends Component
{
    public string $phone = '';

    public string $code = '';

    public string $name = '';

    #[Locked]
    public string $step = 'phone'; // phone → code → name

    #[Locked]
    public ?string $devCode = null;

    #[Locked]
    public ?string $verifiedPhone = null;

    public function mount()
    {
        if (auth()->check()) {
            return $this->redirectRoute('account', navigate: true);
        }
    }

    public function sendCode(OtpService $otp): void
    {
        $this->validate(['phone' => ['required', 'string', 'max:20']], [], ['phone' => 'téléphone']);

        try {
            $this->devCode = $otp->send($this->phone);
            $this->step = 'code';
        } catch (WorkflowException $e) {
            $this->addError('phone', $e->getMessage());
        }
    }

    public function changePhone(): void
    {
        $this->reset('code', 'devCode');
        $this->step = 'phone';
    }

    public function verify(OtpService $otp)
    {
        $this->validate(['code' => ['required', 'digits:'.config('faichap.otp.length', 6)]], [], ['code' => 'code']);

        try {
            if (! $otp->verify($this->phone, $this->code)) {
                $this->addError('code', 'Code incorrect.');

                return null;
            }
        } catch (WorkflowException $e) {
            $this->step = 'phone';
            $this->addError('phone', $e->getMessage());

            return null;
        }

        $this->verifiedPhone = Phone::normalize($this->phone);
        $user = User::withTrashed()->where('phone', $this->verifiedPhone)->first();

        if ($user === null) {
            $this->step = 'name';

            return null;
        }

        return $this->loginAs($user);
    }

    public function register()
    {
        abort_if($this->verifiedPhone === null, 403);
        $this->validate(['name' => ['required', 'string', 'min:2', 'max:100']], [], ['name' => 'nom']);

        $user = User::create(['name' => trim($this->name), 'phone' => $this->verifiedPhone, 'is_active' => true]);

        return $this->loginAs($user);
    }

    private function loginAs(User $user)
    {
        $refusal = match (true) {
            ! $user->is_active || $user->trashed() => 'Ce compte est désactivé. Contactez FaiChap.',
            // Sinon un simple code SMS ouvrirait l'admin ou l'espace restaurant.
            $user->requiresPassword() => 'Ce numéro est celui d’un compte professionnel : connectez-vous à votre espace avec votre mot de passe. Pour commander, aucun compte n’est nécessaire.',
            default => null,
        };

        if ($refusal !== null) {
            $this->reset('code', 'devCode', 'verifiedPhone');
            $this->step = 'phone';
            $this->addError('phone', $refusal);

            return null;
        }

        $user->forceFill(['phone_verified_at' => $user->phone_verified_at ?? now(), 'last_login_at' => now()])->save();
        Auth::login($user, remember: true);
        session()->regenerate();

        // Rattacher au compte les commandes passées sans compte depuis ce navigateur.
        Order::whereIn('id', session('client.order_ids', []))->whereNull('user_id')
            ->where('customer_phone', $user->phone)->update(['user_id' => $user->id]);

        return $this->redirectIntended(route('account'), navigate: true);
    }

    public function render()
    {
        return view('livewire.client.login-page');
    }
}
