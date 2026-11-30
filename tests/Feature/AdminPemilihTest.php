<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPemilihTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UserSeeder::class);
    }

    public function test_non_admin_cannot_access_manajemen_pemilih(): void
    {
        $pemilih = User::factory()->make([
            'id' => 10,
            'role' => 'pemilih',
        ]);

        $this->actingAs($pemilih)->get('/admin/pemilih')->assertForbidden();
    }

    public function test_admin_can_view_manajemen_pemilih_page(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'name' => 'Ahmad Fauzan',
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/admin/pemilih');

        $response->assertOk();
        $response->assertSee('Manajemen Pemilih');
        $response->assertSee('Semua Region');
        $response->assertSee('Regional 1 - Jakarta, Banten, dan Jawa Barat');
        $response->assertSee('Regional 3 - Jawa Timur');
        $response->assertSee('Regional Istimewa - Sumatera Selatan dan Nusa Tenggara Barat');
        $response->assertSee('Ahmad Fauzi');
        $response->assertDontSee('Status akun');
    }

    public function test_filter_region_filters_voters_by_university_region(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'role' => 'admin',
        ]);

        // Regional 3 - Jawa Timur: ITS (Ahmad Fauzi) & UNAIR (Lestari Dewi)
        $response = $this->actingAs($admin)->get('/admin/pemilih?region=regional-3');

        $response->assertOk();
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('Lestari Dewi');
        $response->assertDontSee('Siti Nurhaliza'); // UGM (Regional 2)
        $response->assertDontSee('Nur Aisyah');     // UINAM (Regional 4)
        $response->assertDontSee('Bagas Ramadhan'); // UNRAM (Regional Istimewa)
    }

    public function test_filter_status_memilih_and_search_work(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'role' => 'admin',
        ]);

        $responseMemilih = $this->actingAs($admin)->get('/admin/pemilih?status_memilih=sudah');
        $responseMemilih->assertOk();
        $responseMemilih->assertSee('Siti Nurhaliza');
        $responseMemilih->assertDontSee('Ahmad Fauzi');

        $responseSearch = $this->actingAs($admin)->get('/admin/pemilih?q=Fauzi');
        $responseSearch->assertOk();
        $responseSearch->assertSee('Ahmad Fauzi');
        $responseSearch->assertDontSee('Siti Nurhaliza');
    }

    public function test_admin_can_export_filtered_voters_csv(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/admin/pemilih/export?region=regional-istimewa');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('Bagas Ramadhan', $content);
        $this->assertStringContainsString('Rendi Kurniawan', $content);
        $this->assertStringNotContainsString('Ahmad Fauzi', $content);
    }
}
