<?php

namespace App\Notifications\Channels;

use App\Notifications\Messages\WhatsAppMessage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** WhatsApp Cloud API de Meta, sans intermédiaire (section 2.4). */
class CloudApiWhatsAppClient implements WhatsAppClient
{
    public function send(string $phone, WhatsAppMessage $message): string
    {
        $config = config('faichap.notifications.whatsapp');

        if (blank($config['token']) || blank($config['phone_number_id'])) {
            throw new RuntimeException('WhatsApp Cloud API non configurée (WHATSAPP_TOKEN, WHATSAPP_PHONE_NUMBER_ID).');
        }

        $components = [[
            'type' => 'body',
            'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], $message->params),
        ]];

        // Modèle « authentication » : le code est aussi passé au bouton « copier le code ».
        if ($message->category === 'authentication') {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => (string) ($message->params[0] ?? '')]]];
        }

        $response = Http::withToken($config['token'])
            ->timeout(15)
            ->retry(2, 500, throw: false)
            ->post("https://graph.facebook.com/{$config['api_version']}/{$config['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $message->template,
                    'language' => ['code' => $config['language']],
                    'components' => $components,
                ],
            ]);

        if ($response->failed() || ! $response->json('messages.0.id')) {
            throw new RuntimeException('WhatsApp : '.($response->json('error.message') ?? 'HTTP '.$response->status()));
        }

        return $response->json('messages.0.id');
    }
}
