<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.admin_panel.username', 'admin');
        config()->set('services.admin_panel.password', 'super_secret_pass');
    }

    public function test_unauthenticated_requests_to_admin_clients_redirect_to_login(): void
    {
        $client = Client::create([
            'business_name' => 'Protected Store',
            'owner_phone' => '919876543210',
        ]);

        $this->get('/admin/clients')->assertRedirect(route('admin.login'));
        $this->post('/admin/clients', ['business_name' => 'Hack'])->assertRedirect(route('admin.login'));
        $this->post(route('admin.clients.approve', $client))->assertRedirect(route('admin.login'));
        $this->post(route('admin.clients.suspend', $client))->assertRedirect(route('admin.login'));
    }

    public function test_login_page_renders_successfully(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Admin Login')
            ->assertSee('Sign In');
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->from('/admin/login')
            ->post('/admin/login', [
                'username' => 'admin',
                'password' => 'wrong_password',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('username')
            ->assertSessionMissing('admin_authenticated');

        $this->get('/admin/clients')->assertRedirect(route('admin.login'));
    }

    public function test_empty_env_credentials_block_login(): void
    {
        config()->set('services.admin_panel.username', '');
        config()->set('services.admin_panel.password', '');

        $this->from('/admin/login')
            ->post('/admin/login', [
                'username' => 'admin',
                'password' => 'anything',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('username')
            ->assertSessionMissing('admin_authenticated');
    }

    public function test_valid_login_allows_access_and_logout_revokes_access(): void
    {
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'super_secret_pass',
        ])
            ->assertRedirect(route('admin.clients.index'))
            ->assertSessionHas('admin_authenticated', true);

        $this->get('/admin/clients')
            ->assertOk()
            ->assertSee('Logout')
            ->assertSee('WhatsApp Bot SaaS');

        $this->post('/admin/logout')
            ->assertRedirect(route('admin.login'))
            ->assertSessionMissing('admin_authenticated');

        $this->get('/admin/clients')->assertRedirect(route('admin.login'));
    }
}
