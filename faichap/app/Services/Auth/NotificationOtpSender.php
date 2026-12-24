<?php

namespace App\Services\Auth;

use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Facades\Notification;

/** Codes OTP par WhatsApp (catégorie authentication), SMS en repli. */
class NotificationOtpSender implements OtpSender
{
    public function send(string $phone, string $code): void
    {
        Notification::route('whatsapp', $phone)->route('sms', $phone)->notifyNow(new OtpCodeNotification($code));
    }
}
