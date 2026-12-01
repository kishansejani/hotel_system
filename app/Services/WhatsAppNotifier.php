<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * WhatsApp alerts for the owner.
 *
 * Version 1: every message is written to storage/logs/whatsapp.log.
 * To send real messages later, fill WHATSAPP_TOKEN and WHATSAPP_PHONE_ID in .env
 * (Meta WhatsApp Cloud API) and set the owner's number in Admin → Settings.
 */
class WhatsAppNotifier
{
    public function newOrder(Order $order): void
    {
        $this->send(sprintf(
            'New order #%d · %s · %s',
            $order->order_number,
            $order->diningTable->name,
            Setting::money($order->total)
        ));
    }

    public function lowStock(MenuItem $item): void
    {
        $this->send(sprintf('Low stock: %s – %d portions left', $item->name, $item->stock));
    }

    public function send(string $message): void
    {
        Log::build(['driver' => 'single', 'path' => storage_path('logs/whatsapp.log')])
            ->info($message);

        $to = preg_replace('/\D/', '', (string) Setting::get('owner_whatsapp'));
        if (! $to) {
            return;
        }

        // Option 1: CallMeBot (free, 2-minute setup, no Meta account needed)
        if ($callmebotKey = config('services.whatsapp.callmebot_key')) {
            $this->sendCallMeBot($to, $message, $callmebotKey);

            return;
        }

        // Option 2: UltraMsg (QR-scan WhatsApp Web API)
        if (($instance = config('services.whatsapp.ultramsg_instance')) && ($uToken = config('services.whatsapp.ultramsg_token'))) {
            $this->sendUltraMsg($to, $message, $instance, $uToken);

            return;
        }

        // Option 3: Official Meta WhatsApp Cloud API
        $token = config('services.whatsapp.token');
        $phoneId = config('services.whatsapp.phone_id');

        if (! $token || ! $phoneId) {
            return;
        }

        $payload = ['messaging_product' => 'whatsapp', 'to' => $to];

        if ($template = config('services.whatsapp.template')) {
            // Approved template with ONE body variable, e.g. "Spice Garden alert: {{1}}".
            // Works any time. Template parameters cannot contain new lines or tabs.
            $payload += [
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => config('services.whatsapp.template_lang', 'en')],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => [['type' => 'text', 'text' => $this->flatten($message)]],
                    ]],
                ],
            ];
        } else {
            // Plain text: only delivered if the owner messaged this number in the last 24 hours.
            $payload += ['type' => 'text', 'text' => ['body' => $message]];
        }

        try {
            Http::withToken($token)->timeout(8)
                ->post("https://graph.facebook.com/v20.0/{$phoneId}/messages", $payload)
                ->throw();
        } catch (Throwable $e) {
            Log::warning('WhatsApp send failed: '.$e->getMessage());
        }
    }

    private function sendCallMeBot(string $to, string $message, string $apiKey): void
    {
        try {
            Http::timeout(10)->get('https://api.callmebot.com/whatsapp.php', [
                'phone' => $to,
                'text' => $message,
                'apikey' => $apiKey,
            ])->throw();
        } catch (Throwable $e) {
            Log::warning('CallMeBot WhatsApp send failed: '.$e->getMessage());
        }
    }

    private function sendUltraMsg(string $to, string $message, string $instance, string $token): void
    {
        try {
            Http::asForm()->timeout(10)
                ->post("https://api.ultramsg.com/{$instance}/messages/chat", [
                    'token' => $token,
                    'to' => '+'.$to,
                    'body' => $message,
                ])->throw();
        } catch (Throwable $e) {
            Log::warning('UltraMsg WhatsApp send failed: '.$e->getMessage());
        }
    }

    private function flatten(string $message): string
    {
        $flat = preg_replace('/\s*\n\s*/', ' | ', trim($message));
        $flat = preg_replace('/ {4,}/', '   ', str_replace("\t", ' ', $flat));

        return mb_substr($flat, 0, 1000);
    }
}
