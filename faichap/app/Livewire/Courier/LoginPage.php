<?php

namespace App\Livewire\Courier;

use App\Exceptions\WorkflowException;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Connexion livreur : téléphone + code. Seuls les livreurs actifs créés par FaiChap peuvent entrer.
 * Le même message s'affiche que le numéro soit connu ou non (pas d'énumération des livreurs).
 */
#[Layout('layouts.courier')]
#[Title('Connexion')]
class LoginPage extends Component
{
    public string $phone = '';

    public string $code = '';

    #[Locked]
    public string $step = 'phone';

    #[Locked]
    public ?string $devCode = null;

    public function mount()
    {
        if (auth()->user()?->courier?->is_active) {
            return $this->redirectRoute('livreur.tour', navigate: true);
        }
    }

    private function courierUser(): ?User
    {
        return User::where('phone', Phone::normalize($this->phone))
            ->where('is_active', true)
            ->whereHas('courier', fn ($q) => $q->where('is_active', true))
            ->first();
    }

    public function sendCode(OtpService $otp): void
    {
        $this->validate(['phone' => ['required', 'string', 'max:20']], [], ['phone' => 'téléphone']);

        try {
            if ($this->courierUser()) {
                $this->devCode = $otp->send($this->phone);
            } elseif (! preg_match('/^01\d{8}$/', Phone::normalize($this->phone))) {
                throw new WorkflowException('Numéro invalide : 10 chiffres commençant par 01.');
            }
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
        $user = $this->courierUser();

        try {
            $valid = $user !== null && $otp->verify($this->phone, $this->code);
        } catch (WorkflowException $e) {
            $this->addError('code', $e->getMessage());

            return null;
        }

        if (! $valid) {
            $this->addError('code', 'Code incorrect.');

            return null;
        }

        $user->forceFill(['last_login_at' => now(), 'phone_verified_at' => $user->phone_verified_at ?? now()])->save();
        Auth::login($user, remember: true);
        session()->regenerate();

        return $this->redirectRoute('livreur.tour', navigate: true);
    }

    public function render()
    {
        return view('livewire.courier.login-page');
    }
}
