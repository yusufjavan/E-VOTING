<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_admin_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_non_admin_user_cannot_access_admin_dashboard(): void
    {
        $pemilih = User::factory()->make([
            'id' => 10,
            'role' => 'pemilih',
        ]);

        $response = $this->actingAs($pemilih)->get('/admin/dashboard');

        $response->assertForbidden();
    }

    public function test_admin_can_view_admin_dashboard_with_expected_sections(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'name' => 'Ahmad Fauzan',
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Ringkasan pemilihan');
        $response->assertSee('Total Pemilih');
        $response->assertSee('Sudah Memilih');
        $response->assertSee('Belum Memilih');
        $response->assertSee('Total Kandidat');
        $response->assertSee('Partisipasi pemilih');
        $response->assertSee('Partisipasi pemungutan suara');
        $response->assertSee('Pemilihan aktif');
        $response->assertSee('Pengumuman terbaru');
        $response->assertSee('Ahmad Fauzan');
    }

    public function test_dashboard_route_redirects_admin_to_admin_dashboard(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertRedirect(route('admin.dashboard'));
    }
}
