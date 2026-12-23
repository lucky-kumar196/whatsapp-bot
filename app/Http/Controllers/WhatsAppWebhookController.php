<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\AdminAlertService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function __construct(
        protected WhatsAppService $whatsapp,
        protected AdminAlertService $adminAlert,
    ) {
    }

    /**
     * GET /api/webhook/whatsapp/{client}
     * Meta webhook verification handshake ke liye
     */
    public function verify(Request $request, ?Client $client = null)
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        $expectedToken = $client !== null
            ? (string) $client->wa_verify_token
            : (string) config('services.whatsapp.verify_token', 'secret_123');

        if ($mode === 'subscribe' && $expectedToken !== '' && is_string($token) && hash_equals($expectedToken, $token)) {
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response()->json([
            'error' => 'Forbidden',
        ], 403);
    }

    /**
     * POST /api/webhook/whatsapp/{client}
     * Incoming WhatsApp messages handle karne ke liye
     */
    public function handle(Request $request, ?Client $client = null)
    {
        if ($client !== null) {
            if (!$client->is_approved) {
                Log::info('WhatsApp Webhook Blocked: Client not approved', [
                    'client_id' => $client->id,
                    'business_name' => $client->business_name,
                ]);

                return response()->json([
                    'status' => 'blocked',
                    'reason' => 'Client is not approved or is suspended.',
                ], 200);
            }

            if ($client->plan_expires_at === null || !$client->plan_expires_at->isFuture()) {
                if ($client->plan_expires_at !== null && !$client->expiry_alert_sent) {
                    $sent = $this->adminAlert->sendPlanExpiredAlert($client);
                    if ($sent) {
                        $client->forceFill(['expiry_alert_sent' => true])->save();
                    }
                }

                Log::info('WhatsApp Webhook Blocked: Client plan expired', [
                    'client_id' => $client->id,
                    'business_name' => $client->business_name,
                    'plan_expires_at' => $client->plan_expires_at?->toDateTimeString(),
                ]);

                return response()->json([
                    'status' => 'blocked',
                    'reason' => 'Client plan has expired.',
                ], 200);
            }

            $whatsapp = $this->whatsapp->forClient($client);
            $storeName = $client->business_name;
            $shopUrl = $client->shopify_domain
                ? 'https://' . rtrim(ltrim(preg_replace('#^https?://#i', '', trim($client->shopify_domain)) ?? '', '/'), '/')
                : 'https://yourstore.com';
        } else {
            $whatsapp = $this->whatsapp;
            $storeName = 'Hamare store';
            $shopUrl = 'https://yourstore.com';
        }

        $data = $request->all();
        Log::info('WhatsApp Incoming Webhook', [
            'client_id' => $client?->id,
            'payload' => $data,
        ]);

        $message = $data['entry'][0]['changes'][0]['value']['messages'][0] ?? null;

        if (!$message) {
            return response()->json(['status' => 'ok'], 200);
        }

        $from = $message['from'] ?? null;
        $type = $message['type'] ?? '';

        if (!$from) {
            return response()->json(['status' => 'ok'], 200);
        }

        // Normal text message
        if ($type === 'text') {
            $text = strtolower(trim($message['text']['body'] ?? ''));

            if (in_array($text, ['hi', 'hello', 'hey', 'menu', 'hii'], true)) {
                $whatsapp->sendButtons(
                    $from,
                    "Namaste! {$storeName} par aapka swagat hai. Bataiye aaj kya madad karein?",
                    [
                        'track_order' => 'Track Order',
                        'shop_now' => 'Shop Now',
                        'support' => 'Talk to Support',
                    ]
                );
            } elseif (str_starts_with($text, '#') || is_numeric($text)) {
                $orderNo = ltrim($text, '#');
                // Next step mein yahan ShopifyService call hoga
                $whatsapp->sendText($from, "Order #{$orderNo} check kar rahe hain... (Shopify API connect hona baki hai)");
            } else {
                $whatsapp->sendText($from, "Menu dekhne ke liye *Hi* type karein ya apna *Order Number* (jaise #1001) bhejein.");
            }
        }

        // Interactive button click
        if ($type === 'interactive') {
            $buttonId = $message['interactive']['button_reply']['id'] ?? '';

            if ($buttonId === 'track_order') {
                $whatsapp->sendText($from, "Please apna Order Number bhejein (example: #1001).");
            } elseif ($buttonId === 'shop_now') {
                $whatsapp->sendText($from, "Hamari latest collection yahan dekhein: {$shopUrl}");
            } elseif ($buttonId === 'support') {
                $whatsapp->sendText($from, "Apni query yahan likh dein, hamari team jaldi reply karegi!");
            }
        }

        return response()->json(['status' => 'ok'], 200);
    }
}
