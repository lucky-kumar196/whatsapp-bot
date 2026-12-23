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

    public function test_valid_onboarding_creates_unapproved_client_and_triggers_admin_alert(): void
    {
        config()->set('services.admin_alert.phone', '919111111111');
        config()->set('services.admin_alert.phone_id', '999888777');
        config()->set('services.admin_alert.token', 'system_token_xyz');
        config()->set('services.admin_alert.version', 'v25.0');

        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.onboarding']]], 200),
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
        $this->assertNull($client->plan_expires_at);
        $this->assertFalse($client->expiry_alert_sent);
        $this->assertNotSame('attacker_token', $client->wa_verify_token);
        $this->assertSame(24, strlen($client->wa_verify_token));

        // Admin alert sent via Meta Graph API v25.0
        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $body = $request['text']['body'] ?? '';

            return $request->url() === 'https://graph.facebook.com/v25.0/999888777/messages'
                && $request->hasHeader('Authorization', 'Bearer system_token_xyz')
                && ($request['to'] ?? null) === '919111111111'
                && str_contains($body, 'Naya client signup hua hai: Karan Kart (919876543210), Plan: pro.')
                && str_contains($body, 'Admin panel se review karke Approve karein.');
        });

        // Follow redirect to verify success screen shows webhook URL and verify token without admin links
        $response->assertRedirect(route('onboarding.create'))
            ->assertSessionHas('success', 'Request submitted! Verification & approval ke baad aapka bot activate ho jayega.')
            ->assertSessionHas('onboarding_webhook_url', url('/api/webhook/whatsapp/' . $client->id))
            ->assertSessionHas('onboarding_verify_token', $client->wa_verify_token);

        $this->get('/onboarding')
            ->assertOk()
            ->assertSee('Request submitted! Verification &amp; approval ke baad aapka bot activate ho jayega.', false)
            ->assertSee(url('/api/webhook/whatsapp/' . $client->id))
            ->assertSee($client->wa_verify_token)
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
