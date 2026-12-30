<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\AdminAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ClientOnboardingController extends Controller
{
    public function __construct(protected AdminAlertService $adminAlert)
    {
    }

    public function create(): View
    {
        return view('onboarding.create');
    }

    public function store(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'owner_phone' => ['required', 'string', 'max:20'],
            'shopify_domain' => ['required', 'string', 'max:255'],
            'shopify_access_token' => ['nullable', 'string'],
            'wa_phone_number_id' => ['nullable', 'string'],
            'wa_permanent_token' => ['nullable', 'string'],
            'plan_name' => ['required', 'in:basic,pro'],
        ]);

        $keyId = trim((string) config('services.razorpay.key_id', ''));
        $keySecret = trim((string) config('services.razorpay.key_secret', ''));

        if ($keyId === '' || $keySecret === '') {
            Log::error('Razorpay onboarding error: RAZORPAY_KEY_ID or RAZORPAY_KEY_SECRET is missing.', [
                'has_key_id' => $keyId !== '',
                'has_key_secret' => $keySecret !== '',
            ]);

            return redirect()
                ->route('onboarding.create')
                ->withInput()
                ->withErrors(['payment' => 'Payment gateway is temporarily unavailable. Please try again later.']);
        }

        $shopifyDomain = rtrim(
            ltrim(preg_replace('#^https?://#i', '', trim($validated['shopify_domain'])) ?? '', '/'),
            '/'
        );

        $client = Client::create([
            'business_name' => trim($validated['business_name']),
            'owner_phone' => trim($validated['owner_phone']),
            'shopify_domain' => $shopifyDomain,
            'shopify_access_token' => isset($validated['shopify_access_token'])
                ? (trim($validated['shopify_access_token']) ?: null)
                : null,
            'wa_phone_number_id' => isset($validated['wa_phone_number_id'])
                ? (trim($validated['wa_phone_number_id']) ?: null)
                : null,
            'wa_permanent_token' => isset($validated['wa_permanent_token'])
                ? (trim($validated['wa_permanent_token']) ?: null)
                : null,
            'wa_verify_token' => Str::random(24),
            'plan_name' => $validated['plan_name'],
            'is_approved' => false,
            'payment_status' => 'pending',
            'plan_expires_at' => null,
            'expiry_alert_sent' => false,
        ]);

        $amount = $this->getPlanAmountPaise($client->plan_name);

        try {
            $response = Http::withBasicAuth($keyId, $keySecret)
                ->acceptJson()
                ->timeout(15)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => $amount,
                    'currency' => 'INR',
                    'receipt' => 'client_' . $client->id,
                ]);
        } catch (Throwable $e) {
            Log::error('Razorpay order creation exception', [
                'client_id' => $client->id,
                'message' => $e->getMessage(),
            ]);

            $client->delete();

            return redirect()
                ->route('onboarding.create')
                ->withInput()
                ->withErrors(['payment' => 'Could not initiate payment right now. Please try again.']);
        }

        $orderId = $response->json('id');

        if ($response->failed() || !is_string($orderId) || $orderId === '') {
            Log::error('Razorpay order creation failed', [
                'client_id' => $client->id,
                'status' => $response->status(),
                'body' => $response->body(),
                'amount' => $amount,
                'currency' => 'INR',
                'key_mode' => str_starts_with($keyId, 'rzp_live_') ? 'live' : (str_starts_with($keyId, 'rzp_test_') ? 'test' : 'unknown'),
            ]);

            $client->delete();

            return redirect()
                ->route('onboarding.create')
                ->withInput()
                ->withErrors(['payment' => 'Could not create payment order. Please try again.']);
        }

        $client->update([
            'razorpay_order_id' => $orderId,
        ]);

        return view('onboarding.payment', [
            'client' => $client,
            'orderId' => $orderId,
            'amount' => $amount,
            'displayAmount' => $this->formatInr($amount),
            'keyId' => $keyId,
            'paymentError' => null,
        ]);
    }

    public function verifyPayment(Request $request): View|Response
    {
        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        $orderId = trim($validated['razorpay_order_id']);
        $paymentId = trim($validated['razorpay_payment_id']);
        $signature = trim($validated['razorpay_signature']);

        $client = Client::where('razorpay_order_id', $orderId)->first();

        if (!$client) {
            return response()->view('onboarding.payment', [
                'client' => null,
                'orderId' => $orderId,
                'amount' => 0,
                'displayAmount' => '0',
                'keyId' => '',
                'paymentError' => 'Payment order not found. Please start onboarding again.',
            ], 400);
        }

        $keySecret = trim((string) config('services.razorpay.key_secret', ''));
        $amount = $this->getPlanAmountPaise($client->plan_name);

        if ($keySecret === '') {
            Log::error('Razorpay verifyPayment error: RAZORPAY_KEY_SECRET is missing.', [
                'client_id' => $client->id,
            ]);

            return response()->view('onboarding.payment', [
                'client' => $client,
                'orderId' => $client->razorpay_order_id,
                'amount' => $amount,
                'displayAmount' => $this->formatInr($amount),
                'keyId' => trim((string) config('services.razorpay.key_id', '')),
                'paymentError' => 'Payment verification is temporarily unavailable. Please contact support.',
            ], 400);
        }

        $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);

        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Razorpay invalid signature attempt', [
                'client_id' => $client->id,
                'order_id' => $orderId,
                'payment_id' => $paymentId,
            ]);

            return response()->view('onboarding.payment', [
                'client' => $client,
                'orderId' => $client->razorpay_order_id,
                'amount' => $amount,
                'displayAmount' => $this->formatInr($amount),
                'keyId' => trim((string) config('services.razorpay.key_id', '')),
                'paymentError' => 'Invalid payment signature. Payment verify nahi ho saka.',
            ], 400);
        }

        $alreadyPaid = $client->payment_status === 'paid'
            && $client->is_approved
            && $client->razorpay_payment_id === $paymentId;

        if (!$alreadyPaid) {
            $client->update([
                'payment_status' => 'paid',
                'razorpay_payment_id' => $paymentId,
                'is_approved' => true,
                'plan_expires_at' => now()->addDays(30),
                'expiry_alert_sent' => false,
            ]);

            $this->adminAlert->notify(
                "Payment Verified! {$client->business_name} ({$client->owner_phone}) ne {$client->plan_name} plan pay kar diya hai. Bot activated for 30 days."
            );
        }

        $client->refresh();

        return view('onboarding.success', [
            'client' => $client,
            'webhookUrl' => url('/api/webhook/whatsapp/' . $client->id),
            'verifyToken' => $client->wa_verify_token,
        ]);
    }

    private function getPlanAmountPaise(string $planName): int
    {
        return (int) ($planName === 'pro'
            ? config('services.razorpay.price_pro', 99900)
            : config('services.razorpay.price_basic', 49900));
    }

    private function formatInr(int $paise): string
    {
        return $paise % 100 === 0
            ? number_format($paise / 100, 0)
            : number_format($paise / 100, 2);
    }
}
