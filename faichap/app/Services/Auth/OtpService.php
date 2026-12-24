<?php

namespace App\Services\Auth;

use App\Exceptions\WorkflowException;
use App\Support\Phone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Codes à usage unique pour la connexion par téléphone (section 5) :
 * code haché, durée de vie limitée, nombre d'essais et d'envois limités.
 */
class OtpService
{
    public function __construct(private OtpSender $sender) {}

    /** Envoie un nouveau code ; renvoie le code uniquement en environnement local (affichage de test). */
    public function send(string $phone): ?string
    {
        $phone = Phone::normalize($phone);
        $this->guardPhone($phone);

        $key = "otp-send:{$phone}";
        $max = (int) config('faichap.otp.max_sends_per_hour', 5);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw new WorkflowException("Trop de codes demandés. Réessayez dans {$minutes} min.");
        }
        RateLimiter::hit($key, 3600);

        $length = (int) config('faichap.otp.length', 6);
        $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);

        Cache::put($this->cacheKey($phone), [
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes((int) config('faichap.otp.ttl_minutes', 10)));

        $this->sender->send($phone, $code);

        return app()->isLocal() ? $code : null;
    }

    /** Vérifie le code ; il est détruit après succès ou après trop d'essais. */
    public function verify(string $phone, string $code): bool
    {
        $phone = Phone::normalize($phone);
        $entry = Cache::get($this->cacheKey($phone));

        if ($entry === null) {
            throw new WorkflowException('Code expiré : demandez-en un nouveau.');
        }

        $entry['attempts']++;
        if ($entry['attempts'] > (int) config('faichap.otp.max_attempts', 5)) {
            Cache::forget($this->cacheKey($phone));
            throw new WorkflowException('Trop d’essais : demandez un nouveau code.');
        }

        if (! Hash::check(preg_replace('/\D/', '', $code), $entry['hash'])) {
            Cache::put($this->cacheKey($phone), $entry, now()->addMinutes((int) config('faichap.otp.ttl_minutes', 10)));

            return false;
        }

        Cache::forget($this->cacheKey($phone));

        return true;
    }

    private function guardPhone(string $phone): void
    {
        // Numéros mobiles béninois : 10 chiffres commençant par 01.
        if (! preg_match('/^01\d{8}$/', $phone)) {
            throw new WorkflowException('Numéro invalide : 10 chiffres commençant par 01.');
        }
    }

    private function cacheKey(string $phone): string
    {
        return "otp:{$phone}";
    }
}
