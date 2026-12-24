<?php

namespace App\Notifications\Messages;

final class SmsMessage
{
    public function __construct(public readonly string $text) {}
}
