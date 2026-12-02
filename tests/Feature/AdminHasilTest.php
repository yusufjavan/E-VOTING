<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\HasilController;
use App\Models\User;
use App\Repositories\HasilSuaraRepository;
use App\Services\LaporanHasilService;
use Database\Seeders\DatabaseSeeder;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHasilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->make(['id' => 1, 'name' => 'Ahmad Fauzan', 'role' => 'admin']);
    }

    public function test_non_admin_tidak_bisa_membuka_halaman_hasil(): void
    {
        $user = User::factory()->make(['id' => 2, 'role' => 'pemilih']);

        $this->actingAs($user)->get('/admin/hasil')->assertForbidden();
        $this->actingAs($user)->get('/admin/hasil/pratinjau')->assertForbidden();
        $this->actingAs($user)->get('/admin/hasil/ekspor/pdf')->assertForbidden();
    }

    public function test_admin_melihat_perolehan_suara_per_kandidat(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/hasil')
            ->assertOk()
            ->assertSee('Hasil Pemungutan Suara')
            ->assertSee('Perolehan suara kandidat')
            ->assertSee('Peringkat sementara')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Nur Aisyah')
            ->assertSee('Pratinjau laporan');
    }

    public function test_pratinjau_menampilkan_laporan_dan_mencatat_versi_di_sesi(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/hasil/pratinjau')
            ->assertOk()
            ->assertSee('Laporan Hasil Pemungutan Suara')
            ->assertSee('Grafik perolehan suara kandidat')
            ->assertSee('Urutan ini bukan penetapan pemenang.')
            ->assertSessionHas(HasilController::SESI_PRATINJAU);
    }

    public function test_ekspor_ditolak_bila_belum_dipratinjau(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/hasil/ekspor/pdf')
            ->assertRedirect(route('admin.hasil.index'))
            ->assertSessionHas('error');
    }

    public function test_ekspor_ditolak_bila_data_berubah_sejak_pratinjau(): void
    {
        $versiLama = app(LaporanHasilService::class)->susun()['versi'];

        app(HasilSuaraRepository::class)->tambahSuara(1);

        $this->actingAs($this->admin())
            ->withSession([HasilController::SESI_PRATINJAU => $versiLama])
            ->get('/admin/hasil/ekspor/pdf')
            ->assertRedirect(route('admin.hasil.index'))
            ->assertSessionHas('error');
    }

    public function test_ekspor_menghasilkan_pdf_setelah_dipratinjau(): void
    {
        if (! class_exists(Dompdf::class)) {
            $this->markTestSkipped('Pustaka dompdf/dompdf belum terpasang (composer require dompdf/dompdf).');
        }

        $versi = app(LaporanHasilService::class)->susun()['versi'];

        $response = $this->actingAs($this->admin())
            ->withSession([HasilController::SESI_PRATINJAU => $versi])
            ->get('/admin/hasil/ekspor/pdf');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_peringkat_diurutkan_dari_suara_terbanyak(): void
    {
        $hasil = app(HasilSuaraRepository::class);
        $hasil->tambahSuara(2);
        $hasil->tambahSuara(2);

        $laporan = app(LaporanHasilService::class)->susun();

        $this->assertSame(2, $laporan['peringkat'][0]['id']);
        $this->assertSame(1, $laporan['peringkat'][0]['peringkat']);
    }
}
