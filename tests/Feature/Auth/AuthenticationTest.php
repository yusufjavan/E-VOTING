<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('NIA PBSB')
            ->assertSee('Portal CSSMoRA PBSB')
            ->assertSee('AMAN')
            ->assertDontSee('Ingat saya')
            ->assertDontSee('Lupa password?')
            ->assertDontSee('Daftar di sini');
    }

    public function test_landing_page_offers_login_without_a_registration_link(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('login'))
            ->assertDontSee(route('register'));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'role' => 'pemilih',
        ]);

        $response = $this->post('/login', [
            'identifier' => $user->nia_pbsb,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Logout');
    }

    public function test_users_cannot_authenticate_using_email(): void
    {
        $user = User::factory()->create([
            'email' => 'pemilih@example.test',
        ]);

        $this->post('/login', [
            'identifier' => 'pemilih@example.test',
            'password' => 'password',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_admin_accounts_authenticate_and_redirect_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => null,
        ]);

        $response = $this->post('/login', [
            'identifier' => $admin->nia_pbsb,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_pemilih_cannot_access_admin_dashboard(): void
    {
        $pemilih = User::factory()->create([
            'role' => 'pemilih',
            'email' => null,
        ]);

        $this->actingAs($pemilih)->get('/admin')->assertForbidden();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'identifier' => $user->nia_pbsb,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
