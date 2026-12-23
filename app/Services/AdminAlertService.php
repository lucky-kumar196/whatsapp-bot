<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminAlertService
{
    protected string $adminPhone;
    protected string $phoneNumberId;
    protected string $token;
    protected string $version;

    public function __construct()
    {
        $this->adminPhone = trim((string) config('services.admin_alert.phone', ''));
        $this->phoneNumberId = trim((string) config('services.admin_alert.phone_id', ''));
        $this->token = trim((string) config('services.admin_alert.token', ''));
        $this->version = trim((string) config('services.admin_alert.version', 'v25.0')) ?: 'v25.0';
    }

    /**
     * Alias helper for sending admin notifications via WhatsApp
     */
    public function notify(string $message): bool
    {
        return $this->sendAlert($message);
    }

    /**
     * Admin ko WhatsApp alert bhejne ke liye (Meta Graph API v25.0)
     */
    public function sendAlert(string $message): bool
    {
        if ($this->adminPhone === '' || $this->phoneNumberId === '' || $this->token === '') {
            Log::warning('AdminAlertService skipped: ADMIN_ALERT_PHONE, SYSTEM_WA_PHONE_ID, or SYSTEM_WA_TOKEN is missing.');

            return false;
        }

        $url = "https://graph.facebook.com/{$this->version}/{$this->phoneNumberId}/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $this->adminPhone,
            'type' => 'text',
            'text' => ['body' => $message],
        ];

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->timeout(10)
                ->post($url, $payload);

            if ($response->failed()) {
                Log::error('AdminAlertService WhatsApp API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::error('AdminAlertService Exception', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Client ka plan expire hone par admin ko formatted alert bhejne ke liye
     */
    public function sendPlanExpiredAlert(Client $client): bool
    {
        $expiredAt = $client->plan_expires_at?->toDateTimeString() ?? 'N/A';

        $message = "Plan Expired Alert\n"
            . "Client: {$client->business_name} (ID: {$client->id})\n"
            . "Owner Phone: " . ($client->owner_phone ?: 'N/A') . "\n"
            . "Plan: {$client->plan_name}\n"
            . "Expired At: {$expiredAt}\n"
            . "Bot automatically blocked kar diya gaya hai.";

        return $this->sendAlert($message);
    }
}
