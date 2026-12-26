<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.razorpay.key_id', 'rzp_test_key123');
        config()->set('services.razorpay.key_secret', 'rzp_test_secret456');
        config()->set('services.razorpay.price_basic', 49900);
        config()->set('services.razorpay.price_pro', 99900);

        config()->set('services.admin_alert.phone', '919111111111');
        config()->set('services.admin_alert.phone_id', '999888777');
        config()->set('services.admin_alert.token', 'system_token_xyz');
        config()->set('services.admin_alert.version', 'v25.0');
    }

    public function test_onboarding_submit_creates_razorpay_order_and_hides_webhook_details(): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_TestBasic001',
                'amount' => 49900,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $response = $this->post('/onboarding', [
            'business_name' => 'Basic Shop',
            'owner_phone' => '919876543210',
            'shopify_domain' => 'https://basic-shop.myshopify.com/',
            'plan_name' => 'basic',
            'is_approved' => true,
            'payment_status' => 'paid',
        ]);

        $client = Client::firstOrFail();

        $this->assertSame('order_TestBasic001', $client->razorpay_order_id);
        $this->assertNull($client->razorpay_payment_id);
        $this->assertSame('pending', $client->payment_status);
        $this->assertFalse($client->is_approved);
        $this->assertNull($client->plan_expires_at);
        $this->assertFalse($client->expiry_alert_sent);

        Http::assertSent(function ($request) use ($client) {
            return $request->url() === 'https://api.razorpay.com/v1/orders'
                && ($request['amount'] ?? null) === 49900
                && ($request['currency'] ?? null) === 'INR'
                && ($request['receipt'] ?? null) === 'client_' . $client->id;
        });

        $response->assertOk()
            ->assertSee('Basic Shop')
            ->assertSee('499')
            ->assertSee('https://checkout.razorpay.com/v1/checkout.js')
            ->assertSee('Pay Now')
            ->assertDontSee($client->wa_verify_token)
            ->assertDontSee('/api/webhook/whatsapp/' . $client->id);
    }

    public function test_invalid_razorpay_signature_is_rejected_and_client_stays_unapproved(): void
    {
        Http::fake();

        $client = Client::create([
            'business_name' => 'Unpaid Store',
            'owner_phone' => '919000000002',
            'shopify_domain' => 'unpaid-store.myshopify.com',
            'wa_verify_token' => 'secret_verify_token_abc',
            'plan_name' => 'pro',
            'razorpay_order_id' => 'order_InvalidSig001',
            'payment_status' => 'pending',
            'is_approved' => false,
            'plan_expires_at' => null,
            'expiry_alert_sent' => false,
        ]);

        $response = $this->post('/onboarding/verify-payment', [
            'razorpay_order_id' => 'order_InvalidSig001',
            'razorpay_payment_id' => 'pay_Fake123',
            'razorpay_signature' => 'invalid_signature_value',
        ]);

        $response->assertStatus(400)
            ->assertSee('Invalid payment signature')
            ->assertDontSee('secret_verify_token_abc')
            ->assertDontSee('/api/webhook/whatsapp/' . $client->id);

        $client->refresh();
        $this->assertFalse($client->is_approved);
        $this->assertSame('pending', $client->payment_status);
        $this->assertNull($client->razorpay_payment_id);
        $this->assertNull($client->plan_expires_at);

        Http::assertNothingSent();
    }

    public function test_valid_razorpay_signature_activates_client_and_unlocks_webhook_details(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.paid']]], 200),
        ]);

        $client = Client::create([
            'business_name' => 'Pro Store',
            'owner_phone' => '919888877777',
            'shopify_domain' => 'pro-store.myshopify.com',
            'wa_verify_token' => 'unlock_verify_token_xyz',
            'plan_name' => 'pro',
            'razorpay_order_id' => 'order_ValidPro001',
            'payment_status' => 'pending',
            'is_approved' => false,
            'plan_expires_at' => null,
            'expiry_alert_sent' => true,
        ]);

        $paymentId = 'pay_ValidPro999';
        $validSignature = hash_hmac('sha256', 'order_ValidPro001|' . $paymentId, 'rzp_test_secret456');

        $response = $this->post('/onboarding/verify-payment', [
            'razorpay_order_id' => 'order_ValidPro001',
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $validSignature,
        ]);

        $response->assertOk()
            ->assertSee('Payment Verified')
            ->assertSee(url('/api/webhook/whatsapp/' . $client->id))
            ->assertSee('unlock_verify_token_xyz');

        $client->refresh();
        $this->assertTrue($client->is_approved);
        $this->assertSame('paid', $client->payment_status);
        $this->assertSame($paymentId, $client->razorpay_payment_id);
        $this->assertFalse($client->expiry_alert_sent);
        $this->assertNotNull($client->plan_expires_at);
        $this->assertTrue($client->plan_expires_at->isFuture());
        $this->assertGreaterThanOrEqual(29, now()->diffInDays($client->plan_expires_at));

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $body = $request['text']['body'] ?? '';

            return $request->url() === 'https://graph.facebook.com/v25.0/999888777/messages'
                && str_contains($body, 'Payment Verified! Pro Store (919888877777) ne pro plan pay kar diya hai. Bot activated for 30 days.');
        });
    }
}
