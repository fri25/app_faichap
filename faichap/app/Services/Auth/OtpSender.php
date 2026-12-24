<?php

namespace App\Services\Auth;

/** Canal d'envoi des codes OTP (WhatsApp « authentication », SMS en repli — section 4.6). */
interface OtpSender
{
    public function send(string $phone, string $code): void;
}
