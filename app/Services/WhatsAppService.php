<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    protected string $token;
    protected string $phoneNumberId;
    protected string $version;

    public function __construct(?string $token = null, ?string $phoneNumberId = null, ?string $version = null)
    {
        $this->token = trim($token ?? (string) config('services.whatsapp.token', ''));
        $this->phoneNumberId = trim($phoneNumberId ?? (string) config('services.whatsapp.phone_id', ''));
        $this->version = trim($version ?? (string) config('services.whatsapp.version', 'v25.0')) ?: 'v25.0';
    }

    /**
     * Specific tenant client ke credentials ke sath naya instance return karta hai
     */
    public function forClient(Client $client): self
    {
        return new self(
            token: (string) $client->wa_permanent_token,
            phoneNumberId: (string) $client->wa_phone_number_id,
            version: $this->version,
        );
    }

    /**
     * Normal text message bhejne ke liye
     */
    public function sendText(string $to, string $message): array
    {
        return $this->sendPayload([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['body' => $message],
        ]);
    }

    /**
     * Interactive buttons (max 3 buttons) bhejne ke liye
     */
    public function sendButtons(string $to, string $bodyText, array $buttons): array
    {
        $formattedButtons = [];
        foreach (array_slice($buttons, 0, 3) as $id => $title) {
            $formattedButtons[] = [
                'type' => 'reply',
                'reply' => [
                    'id' => (string) $id,
                    'title' => substr((string) $title, 0, 20), // Meta limit: max 20 chars
                ],
            ];
        }

        return $this->sendPayload([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => ['text' => $bodyText],
                'action' => ['buttons' => $formattedButtons],
            ],
        ]);
    }

    /**
     * Approved Meta Template (Order Alert / Abandoned Cart) bhejne ke liye
     */
    public function sendTemplate(string $to, string $templateName, string $langCode = 'en_US', array $parameters = []): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $langCode],
            ],
        ];

        if (!empty($parameters)) {
            $bodyParams = array_map(fn ($value) => [
                'type' => 'text',
                'text' => (string) $value,
            ], $parameters);

            $payload['template']['components'] = [
                [
                    'type' => 'body',
                    'parameters' => $bodyParams,
                ],
            ];
        }

        return $this->sendPayload($payload);
    }

    /**
     * Core Meta Graph API call
     */
    protected function sendPayload(array $payload): array
    {
        if ($this->token === '' || $this->phoneNumberId === '') {
            Log::warning('WhatsAppService skipped: missing token or phone number ID.', [
                'has_token' => $this->token !== '',
                'has_phone_id' => $this->phoneNumberId !== '',
            ]);

            return [];
        }

        $url = "https://graph.facebook.com/{$this->version}/{$this->phoneNumberId}/messages";

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->timeout(10)
                ->post($url, $payload);

            if ($response->failed()) {
                Log::error('WhatsApp API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'payload' => $payload,
                ]);
            }

            return $response->json() ?? [];
        } catch (Throwable $e) {
            Log::error('WhatsApp API Exception', [
                'message' => $e->getMessage(),
                'payload' => $payload,
            ]);

            return [];
        }
    }
}
