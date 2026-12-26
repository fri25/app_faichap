<?php

use App\Payments\CashOnDeliveryGateway;
use App\Payments\ManualMobileMoneyGateway;

return [
    'contact' => [
        'phone' => env('FAICHAP_PHONE', '01 92 92 92 02'),
        'whatsapp' => env('FAICHAP_WHATSAPP', '2290192929202'),
    ],

    /*
    | Paiement (section 6) : le prestataire n'est pas encore choisi.
    | Chaque moyen de paiement est servi par une passerelle interchangeable.
    */
    'payments' => [
        'gateways' => [
            'mtn_momo' => ManualMobileMoneyGateway::class,
            'moov_money' => ManualMobileMoneyGateway::class,
            'especes' => CashOnDeliveryGateway::class,
        ],
        // Numéros marchands pour la validation manuelle.
        'merchant_numbers' => [
            'mtn_momo' => env('FAICHAP_MERCHANT_MTN', '01 92 92 92 02'),
            'moov_money' => env('FAICHAP_MERCHANT_MOOV', '01 92 92 92 03'),
        ],
    ],

    /*
    | Notifications (section 4.6). Pilotes « log » en développement : les messages sont écrits
    | dans storage/logs au lieu d'être envoyés.
    */
    'notifications' => [
        'whatsapp' => [
            'driver' => env('WHATSAPP_DRIVER', 'log'), // log | cloud
            'api_version' => env('WHATSAPP_API_VERSION', 'v23.0'),
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
            'token' => env('WHATSAPP_TOKEN'),
            'app_secret' => env('WHATSAPP_APP_SECRET'),          // vérification de signature des webhooks
            'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),      // abonnement au webhook
            'language' => 'fr',
            // Délai avant repli SMS si le message n'est pas délivré.
            'fallback_after_minutes' => (int) env('WHATSAPP_FALLBACK_MINUTES', 3),
            // Coût estimé par message (USD, grille Meta « Rest of Africa », à vérifier chaque trimestre).
            'cost_usd' => ['utility' => 0.004, 'authentication' => 0.004],
        ],
        'sms' => [
            'driver' => env('SMS_DRIVER', 'log'), // log (agrégateur à choisir, point n°3)
            'sender' => env('SMS_SENDER', 'FaiChap'),
            'cost_xof' => (int) env('SMS_COST_XOF', 25), // estimation, à remplacer par le devis retenu
        ],
    ],

    'otp' => [
        'length' => 6,
        'ttl_minutes' => 10,
        'max_attempts' => 5,
        'max_sends_per_hour' => 5,          // par numéro
        // Par adresse IP. Larges : les clients d'un même opérateur mobile partagent souvent une adresse.
        'max_sends_per_hour_per_ip' => 40,
        'max_failures_per_hour_per_ip' => 60,
    ],
];
