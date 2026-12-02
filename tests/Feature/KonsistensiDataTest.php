<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\PemilihRepository;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KonsistensiDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::query()->where('role', 'admin')->firstOrFail();
    }

    public function test_data_bawaan_partisipasi_sama_dengan_suara_masuk(): void
    {
        $partisipasi = app(PemilihRepository::class)->statistikPartisipasi();

        $this->assertSame(
            $partisipasi['sudah_memilih'],
            app(HasilSuaraRepository::class)->totalSuaraMasuk(),
            'Jumlah pemilih yang sudah memilih harus sama dengan total suara masuk.'
        );
    }

    public function test_memilih_lewat_halaman_pilih_mencatat_partisipasi_dan_suara(): void
    {
        $hasil = app(HasilSuaraRepository::class);
        $pemilih = app(PemilihRepository::class);

        $suaraAwal = $hasil->totalSuaraMasuk();
        $sudahAwal = $pemilih->statistikPartisipasi()['sudah_memilih'];

        // Hanya pemilih yang login yang dapat memberikan suara (akunnya sendiri).
        $akun = User::query()
            ->where('role', 'pemilih')
            ->where('status_aktif', true)
            ->where('sudah_memilih', false)
            ->firstOrFail();

        $this->actingAs($akun)->post('/pilih', ['candidate_id' => 1])->assertRedirect('/pilih');

        $this->assertSame($suaraAwal + 1, $hasil->totalSuaraMasuk());
        $this->assertSame($sudahAwal + 1, $pemilih->statistikPartisipasi()['sudah_memilih']);

        // Percobaan kedua oleh pemilih yang sama ditolak dan tidak menambah suara.
        $this->actingAs($akun)->post('/pilih', ['candidate_id' => 2])->assertSessionHasErrors('vote');
        $this->assertSame($suaraAwal + 1, $hasil->totalSuaraMasuk());
    }

    public function test_pemilih_yang_sudah_memilih_tidak_dapat_dihapus(): void
    {
        $pemilih = User::query()->where('role', 'pemilih')->where('sudah_memilih', true)->firstOrFail();

        $this->actingAs($this->admin())->delete("/admin/pemilih/{$pemilih->id}")->assertSessionHas('error');

        $this->assertNotNull(app(PemilihRepository::class)->cariById($pemilih->id));
    }

    public function test_edit_pemilih_nonaktif_tidak_mengaktifkannya_kembali(): void
    {
        $pemilih = User::query()->where('role', 'pemilih')->where('status_aktif', false)->firstOrFail();

        $this->actingAs($this->admin())->put("/admin/pemilih/{$pemilih->id}", [
            'nim' => $pemilih->nim,
            'nia_pbsb' => $pemilih->nia_pbsb,
            'nama' => $pemilih->name,
            'email' => $pemilih->email,
            'angkatan' => $pemilih->angkatan,
            'asal_instansi' => $pemilih->asal_instansi,
        ])->assertSessionHas('status');

        $this->assertFalse((bool) app(PemilihRepository::class)->cariById($pemilih->id)['status_aktif']);
    }
}
