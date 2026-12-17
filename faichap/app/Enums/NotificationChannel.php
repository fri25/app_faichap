<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Canal de notification (section 4.6).
 */
enum NotificationChannel: string implements HasColor, HasLabel
{
    use HasOptions;

    case Site = 'site';
    case Push = 'push';
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';
    case Email = 'email';

    public function getLabel(): string
    {
        return match ($this) {
            self::Site => 'Site (cloche)',
            self::Push => 'Push',
            self::Whatsapp => 'WhatsApp',
            self::Sms => 'SMS',
            self::Email => 'Email',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Site => 'gray',
            self::Push => 'info',
            self::Whatsapp => 'success',
            self::Sms => 'warning',
            self::Email => 'primary',
        };
    }
}
