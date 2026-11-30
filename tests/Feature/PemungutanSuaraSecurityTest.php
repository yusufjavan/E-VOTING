<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use App\Services\PemungutanSuaraService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PemungutanSuaraSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_satu_pemilih_hanya_satu_suara_dan_suara_tetap_anonim(): void
    {
        $service = app(PemungutanSuaraService::class);
        $pemilihRepo = app(PemilihRepository::class);
        $hasilRepo = app(HasilSuaraRepository::class);
        $pemilihAktif = User::query()
            ->where('role', 'pemilih')
            ->where('status_aktif', true)
            ->where('sudah_memilih', false)
            ->firstOrFail();

        $awalSuaraKandidat2 = $hasilRepo->suaraUntukKandidat(2);
        $this->assertFalse($pemilihRepo->sudahMemilih($pemilihAktif->id));

        $service->kirimSuara($pemilihAktif->id, 2);

        $this->assertTrue($pemilihRepo->sudahMemilih($pemilihAktif->id));
        $this->assertSame($awalSuaraKandidat2 + 1, $hasilRepo->suaraUntukKandidat(2));

        $pemilih = $pemilihRepo->cariById($pemilihAktif->id);
        $this->assertNotNull($pemilih);
        $this->assertArrayNotHasKey('kandidat_id', $pemilih);
        $this->assertArrayNotHasKey('pilihan', $pemilih);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sudah menggunakan hak pilih');
        $service->kirimSuara($pemilihAktif->id, 2);
    }

    public function test_suara_ditolak_saat_pemilihan_ditutup(): void
    {
        $pengaturanRepo = app(PengaturanRepository::class);
        $pengaturanRepo->perbaruiBanyak(['status_pemilihan' => 'selesai']);
        $pemilihAktif = User::query()
            ->where('role', 'pemilih')
            ->where('status_aktif', true)
            ->where('sudah_memilih', false)
            ->firstOrFail();

        $service = app(PemungutanSuaraService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak dibuka');
        $service->kirimSuara($pemilihAktif->id, 1);
    }

    public function test_pemilih_nonaktif_ditolak(): void
    {
        $pemilihNonAktif = User::query()
            ->where('role', 'pemilih')
            ->where('status_aktif', false)
            ->firstOrFail();

        $service = app(PemungutanSuaraService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak aktif');
        $service->kirimSuara($pemilihNonAktif->id, 1);
    }
}
