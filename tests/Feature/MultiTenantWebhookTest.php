<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MultiTenantWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function sampleMessagePayload(string $text = 'hi', string $from = '919999999999'): array
    {
        return [
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'messages' => [
                                    [
                                        'from' => $from,
                                        'type' => 'text',
                                        'text' => ['body' => $text],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_client_uses_expected_defaults(): void
    {
        $client = Client::create([
            'business_name' => 'Demo Store',
            'owner_phone' => '919876543210',
        ]);

        $client->refresh();

        $this->assertSame('secret_123', $client->wa_verify_token);
        $this->assertFalse($client->is_approved);
        $this->assertSame('basic', $client->plan_name);
        $this->assertNull($client->plan_expires_at);
        $this->assertFalse($client->expiry_alert_sent);
    }

    public function test_webhook_verify_checks_client_token(): void
    {
        $client = Client::create([
            'business_name' => 'Alpha Store',
            'wa_verify_token' => 'alpha_verify_999',
        ]);

        $ok = $this->get("/api/webhook/whatsapp/{$client->id}?hub_mode=subscribe&hub_verify_token=alpha_verify_999&hub_challenge=CHALLENGE_123");
        $ok->assertOk();
        $this->assertSame('CHALLENGE_123', $ok->getContent());

        $bad = $this->getJson("/api/webhook/whatsapp/{$client->id}?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=CHALLENGE_123");
        $bad->assertForbidden()
            ->assertExactJson(['error' => 'Forbidden']);
    }

    public function test_unapproved_client_is_blocked_without_reply(): void
    {
        Http::fake();

        $client = Client::create([
            'business_name' => 'Pending Store',
            'wa_phone_number_id' => '111222333',
            'wa_permanent_token' => 'client_token_abc',
            'is_approved' => false,
            'plan_expires_at' => now()->addDays(10),
        ]);

        $response = $this->postJson("/api/webhook/whatsapp/{$client->id}", $this->sampleMessagePayload());

        $response->assertOk()->assertJson(['status' => 'blocked']);
        Http::assertNothingSent();
    }

    public function test_expired_client_is_blocked_and_sends_single_admin_alert(): void
    {
        config()->set('services.admin_alert.phone', '919111111111');
        config()->set('services.admin_alert.phone_id', '999888777');
        config()->set('services.admin_alert.token', 'system_admin_token');
        config()->set('services.admin_alert.version', 'v25.0');

        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]], 200),
        ]);

        $client = Client::create([
            'business_name' => 'Expired Store',
            'owner_phone' => '919222222222',
            'wa_phone_number_id' => '111222333',
            'wa_permanent_token' => 'client_token_abc',
            'is_approved' => true,
            'plan_expires_at' => now()->subMinute(),
            'expiry_alert_sent' => false,
        ]);

        // First call triggers single admin alert
        $this->postJson("/api/webhook/whatsapp/{$client->id}", $this->sampleMessagePayload())
            ->assertOk()
            ->assertJson(['status' => 'blocked']);

        $client->refresh();
        $this->assertTrue($client->expiry_alert_sent);

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v25.0/999888777/messages'
                && $request->hasHeader('Authorization', 'Bearer system_admin_token')
                && ($request['to'] ?? null) === '919111111111';
        });

        // Second call must NOT send duplicate alert or reply
        $this->postJson("/api/webhook/whatsapp/{$client->id}", $this->sampleMessagePayload())
            ->assertOk()
            ->assertJson(['status' => 'blocked']);

        Http::assertSentCount(1);
    }

    public function test_active_client_replies_with_own_whatsapp_credentials(): void
    {
        config()->set('services.whatsapp.version', 'v25.0');

        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.2']]], 200),
        ]);

        $client = Client::create([
            'business_name' => 'Live Shop',
            'shopify_domain' => 'live-shop.myshopify.com',
            'wa_phone_number_id' => '555666777',
            'wa_permanent_token' => 'tenant_secret_token',
            'is_approved' => true,
            'plan_expires_at' => now()->addDays(15),
        ]);

        $this->postJson("/api/webhook/whatsapp/{$client->id}", $this->sampleMessagePayload('hi', '919000000001'))
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v25.0/555666777/messages'
                && $request->hasHeader('Authorization', 'Bearer tenant_secret_token')
                && ($request['to'] ?? null) === '919000000001';
        });
    }

    public function test_admin_panel_add_approve_and_suspend_flow(): void
    {
        $adminSession = ['admin_authenticated' => true, 'admin_username' => 'admin'];

        $this->withSession($adminSession)
            ->get('/admin/clients')
            ->assertOk()
            ->assertSee('WhatsApp Bot SaaS');

        $this->withSession($adminSession)
            ->post('/admin/clients', [
                'business_name' => 'Beta Store',
                'owner_phone' => '919888888888',
                'shopify_domain' => 'https://beta-store.myshopify.com/',
                'plan_name' => 'pro',
            ])->assertRedirect(route('admin.clients.index'));

        $client = Client::firstOrFail();
        $this->assertSame('beta-store.myshopify.com', $client->shopify_domain);
        $this->assertSame('secret_123', $client->wa_verify_token);
        $this->assertFalse($client->is_approved);

        // Simulate prior alert flag before approving
        $client->update(['expiry_alert_sent' => true]);

        $this->withSession($adminSession)
            ->post(route('admin.clients.approve', $client))
            ->assertRedirect(route('admin.clients.index'));

        $client->refresh();
        $this->assertTrue($client->is_approved);
        $this->assertFalse($client->expiry_alert_sent);
        $this->assertNotNull($client->plan_expires_at);
        $this->assertTrue($client->plan_expires_at->isFuture());

        $this->withSession($adminSession)
            ->post(route('admin.clients.suspend', $client))
            ->assertRedirect(route('admin.clients.index'));

        $client->refresh();
        $this->assertFalse($client->is_approved);
    }

    public function test_legacy_webhook_verify_route_still_works(): void
    {
        config()->set('services.whatsapp.verify_token', 'legacy_token_123');

        $response = $this->get('/api/webhook/whatsapp?hub_mode=subscribe&hub_verify_token=legacy_token_123&hub_challenge=OK_LEGACY');

        $response->assertOk();
        $this->assertSame('OK_LEGACY', $response->getContent());
    }
}
