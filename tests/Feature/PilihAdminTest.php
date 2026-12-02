<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\KandidatRepository;
use App\Repositories\PengaturanRepository;
use Carbon\Carbon;
use Database\Seeders\KandidatSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PilihAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KandidatSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->make(['id' => 1, 'name' => 'Ahmad Fauzan', 'role' => 'admin']);
    }

    private function pemilih(): User
    {
        return User::factory()->create(['role' => 'pemilih', 'status_aktif' => true]);
    }

    private function mulaiPemilihan(): void
    {
        app(PengaturanRepository::class)->perbaruiBanyak([
            'status_pemilihan' => 'berlangsung',
            'waktu_selesai' => Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d H:i:s'),
        ]);
    }

    private function idKandidatPertama(): int|string
    {
        return app(KandidatRepository::class)->aktif()[0]['id'];
    }

    public function test_daftar_kandidat_tampil_untuk_pengunjung_dan_pemilih(): void
    {
        $this->get('/daftar-kandidat')
            ->assertOk()
            ->assertSee('Daftar Kandidat')
            ->assertDontSee('Mode pratinjau admin');

        $this->actingAs($this->pemilih())
            ->get('/daftar-kandidat')
            ->assertOk()
            ->assertDontSee('Mode pratinjau admin');
    }

    public function test_admin_bisa_membuka_daftar_kandidat_dalam_mode_pratinjau(): void
    {
        $this->actingAs($this->admin())
            ->get('/daftar-kandidat')
            ->assertOk()
            ->assertSee('Daftar Kandidat')
            ->assertSee('Mode pratinjau admin')
            ->assertSee('Lihat Halaman Pilih');
    }

    public function test_admin_bisa_membuka_halaman_pilih_tetapi_tanpa_tombol_kirim(): void
    {
        $this->mulaiPemilihan();

        $this->actingAs($this->admin())
            ->get('/pilih')
            ->assertOk()
            ->assertSee('Mode pratinjau admin')
            ->assertSee('Hanya pratinjau')
            ->assertDontSee('Kirim Suara');
    }

    public function test_admin_tidak_bisa_mengirim_suara(): void
    {
        $this->mulaiPemilihan();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from('/pilih')
            ->post('/pilih', ['candidate_id' => $this->idKandidatPertama()])
            ->assertRedirect('/pilih')
            ->assertSessionHasErrors('vote');

        $this->assertFalse((bool) $admin->sudah_memilih);
    }

    public function test_pemilih_melihat_tombol_kirim_dan_modal_konfirmasi(): void
    {
        $this->mulaiPemilihan();

        $this->actingAs($this->pemilih())
            ->get('/pilih')
            ->assertOk()
            ->assertSee('Kirim Suara')
            ->assertSee('Konfirmasi pilihan Anda')
            ->assertSee('id="btn-kirim"', false)
            ->assertSee('id="confirm-modal"', false);
    }

    public function test_pemilih_biasa_tetap_bisa_mengirim_suara(): void
    {
        $this->mulaiPemilihan();
        $pemilih = $this->pemilih();

        $this->actingAs($pemilih)
            ->post('/pilih', ['candidate_id' => $this->idKandidatPertama()])
            ->assertRedirect(route('pilih.index'))
            ->assertSessionHas('status', 'suara_terkirim');

        $this->assertTrue((bool) $pemilih->fresh()->sudah_memilih);
    }
}
