<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClientOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_page_loads_without_auth_or_admin_links(): void
    {
        $response = $this->get('/onboarding');

        $response->assertOk()
            ->assertSee('Apna Store Onboard Karein')
            ->assertDontSee('/admin/clients')
            ->assertDontSee('/admin/login');
    }

    public function test_valid_onboarding_creates_pending_client_and_redirects_to_payment_step(): void
    {
        config()->set('services.razorpay.key_id', 'rzp_test_key');
        config()->set('services.razorpay.key_secret', 'rzp_test_secret');
        config()->set('services.razorpay.price_pro', 99900);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_OnboardingPro01',
                'amount' => 99900,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        // Attempt mass-assignment / privilege escalation fields
        $response = $this->post('/onboarding', [
            'business_name' => 'Karan Kart',
            'owner_phone' => '919876543210',
            'shopify_domain' => 'https://karan-kart.myshopify.com/',
            'shopify_access_token' => 'shpat_secret_123',
            'wa_phone_number_id' => '123456789',
            'wa_permanent_token' => 'EAA_tenant_token',
            'plan_name' => 'pro',
            'is_approved' => true,
            'payment_status' => 'paid',
            'plan_expires_at' => now()->addYear()->toDateTimeString(),
            'expiry_alert_sent' => true,
            'wa_verify_token' => 'attacker_token',
        ]);

        $client = Client::firstOrFail();

        $this->assertSame('Karan Kart', $client->business_name);
        $this->assertSame('919876543210', $client->owner_phone);
        $this->assertSame('karan-kart.myshopify.com', $client->shopify_domain);
        $this->assertSame('pro', $client->plan_name);

        // Security fields must be forced server-side
        $this->assertFalse($client->is_approved);
        $this->assertSame('pending', $client->payment_status);
        $this->assertSame('order_OnboardingPro01', $client->razorpay_order_id);
        $this->assertNull($client->plan_expires_at);
        $this->assertFalse($client->expiry_alert_sent);
        $this->assertNotSame('attacker_token', $client->wa_verify_token);
        $this->assertSame(24, strlen($client->wa_verify_token));

        $response->assertOk()
            ->assertSee('Complete Your Payment')
            ->assertSee('999')
            ->assertDontSee($client->wa_verify_token)
            ->assertDontSee('/api/webhook/whatsapp/' . $client->id)
            ->assertDontSee('/admin/');
    }

    public function test_onboarding_validation_errors_work(): void
    {
        Http::fake();

        $response = $this->from('/onboarding')->post('/onboarding', [
            'business_name' => '',
            'owner_phone' => str_repeat('9', 25),
            'shopify_domain' => '',
            'plan_name' => 'enterprise',
        ]);

        $response->assertRedirect('/onboarding')
            ->assertSessionHasErrors(['business_name', 'owner_phone', 'shopify_domain', 'plan_name']);

        $this->assertDatabaseCount('clients', 0);
        Http::assertNothingSent();
    }
}
