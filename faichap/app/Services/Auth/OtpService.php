<?php

namespace App\Services\Auth;

use App\Exceptions\WorkflowException;
use App\Support\Phone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Codes à usage unique pour la connexion par téléphone (section 5) :
 * code haché, durée de vie fixe, essais et envois limités par numéro ET par adresse IP.
 */
class OtpService
{
    public function __construct(private OtpSender $sender) {}

    /**
     * Envoie un nouveau code ; renvoie le code uniquement en environnement local (affichage de test).
     *
     * $deliver à false : numéro non autorisé (espace livreur). Tout se passe comme pour un vrai envoi, mais rien
     * ne part : les réponses de l'écran ne révèlent donc pas quels numéros sont ceux de livreurs.
     */
    public function send(string $phone, bool $deliver = true): ?string
    {
        $phone = Phone::normalize($phone);
        $this->guardPhone($phone);

        $limits = [
            "otp-send:{$phone}" => (int) config('faichap.otp.max_sends_per_hour', 5),
            $this->ipKey('send') => (int) config('faichap.otp.max_sends_per_hour_per_ip', 40),
        ];
        foreach ($limits as $key => $max) {
            $this->guardLimit($key, $max, 'Trop de codes demandés.');
        }
        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 3600);
        }

        $length = (int) config('faichap.otp.length', 6);
        $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);

        $expiry = now()->addMinutes((int) config('faichap.otp.ttl_minutes', 10));
        Cache::put($this->triesKey($phone), 0, $expiry);
        Cache::put($this->cacheKey($phone), Hash::make($code), $expiry);

        if (! $deliver) {
            return null;
        }

        $this->sender->send($phone, $code);

        return app()->isLocal() ? $code : null;
    }

    /** Vérifie le code ; il est détruit après succès ou après trop d'essais. */
    public function verify(string $phone, string $code): bool
    {
        $phone = Phone::normalize($phone);
        $this->guardLimit($this->ipKey('verify'), (int) config('faichap.otp.max_failures_per_hour_per_ip', 60), 'Trop d’essais.');

        $hash = Cache::get($this->cacheKey($phone));
        if (! is_string($hash)) {
            throw new WorkflowException('Code expiré : demandez-en un nouveau.');
        }

        // Compteur atomique : des essais envoyés en même temps comptent chacun pour un.
        if (Cache::increment($this->triesKey($phone)) > (int) config('faichap.otp.max_attempts', 5)) {
            $this->forget($phone);
            throw new WorkflowException('Trop d’essais : demandez un nouveau code.');
        }

        if (! Hash::check(preg_replace('/\D/', '', $code), $hash)) {
            RateLimiter::hit($this->ipKey('verify'), 3600);

            return false;
        }

        $this->forget($phone);

        return true;
    }

    private function forget(string $phone): void
    {
        Cache::forget($this->cacheKey($phone));
        Cache::forget($this->triesKey($phone));
    }

    private function guardLimit(string $key, int $max, string $message): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            throw new WorkflowException("{$message} Réessayez dans {$minutes} min.");
        }
    }

    private function guardPhone(string $phone): void
    {
        // Numéros mobiles béninois : 10 chiffres commençant par 01.
        if (! preg_match('/^01\d{8}$/', $phone)) {
            throw new WorkflowException('Numéro invalide : 10 chiffres commençant par 01.');
        }
    }

    private function ipKey(string $what): string
    {
        return "otp-{$what}-ip:".request()->ip();
    }

    private function cacheKey(string $phone): string
    {
        return "otp:{$phone}";
    }

    private function triesKey(string $phone): string
    {
        return "otp-tries:{$phone}";
    }
}
