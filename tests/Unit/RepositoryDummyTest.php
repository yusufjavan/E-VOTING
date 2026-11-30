<?php

namespace Tests\Unit;

use App\Repositories\Eloquent\EloquentHasilSuaraRepository;
use App\Repositories\Eloquent\EloquentKandidatRepository;
use App\Repositories\Eloquent\EloquentPemilihRepository;
use App\Repositories\Eloquent\EloquentPengaturanRepository;
use App\Repositories\Eloquent\EloquentPengumumanRepository;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepositoryDummyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seluruh_interface_repository_terikat_ke_implementasi_yang_tepat(): void
    {
        $this->assertInstanceOf(EloquentKandidatRepository::class, app(KandidatRepository::class));
        $this->assertInstanceOf(EloquentPemilihRepository::class, app(PemilihRepository::class));
        $this->assertInstanceOf(EloquentPengaturanRepository::class, app(PengaturanRepository::class));
        $this->assertInstanceOf(EloquentPengumumanRepository::class, app(PengumumanRepository::class));
        $this->assertInstanceOf(EloquentHasilSuaraRepository::class, app(HasilSuaraRepository::class));
    }

    public function test_data_pemilih_tidak_memuat_kredensial_atau_pilihan_suara(): void
    {
        $pemilihRepo = app(PemilihRepository::class);
        $daftar = $pemilihRepo->semua();

        $this->assertNotEmpty($daftar);

        foreach ($daftar as $pemilih) {
            $this->assertArrayNotHasKey('password', $pemilih);
            $this->assertArrayNotHasKey('kode_akses_hash', $pemilih);
            $this->assertArrayNotHasKey('kandidat_id', $pemilih);
            $this->assertArrayNotHasKey('pilihan', $pemilih);
        }
    }

    public function test_verifikasi_kredensial_pemilih_berfungsi_dengan_benar(): void
    {
        $pemilihRepo = app(PemilihRepository::class);

        $valid = $pemilihRepo->verifikasiKredensial('202301001', 'password');
        $this->assertNotNull($valid);
        $this->assertSame('Ahmad Fauzi', $valid['nama']);
        $this->assertArrayNotHasKey('password', $valid);

        $salahToken = $pemilihRepo->verifikasiKredensial('202301001', 'SALAH');
        $this->assertNull($salahToken);

        $nonAktif = $pemilihRepo->verifikasiKredensial('202501005', 'password');
        $this->assertNull($nonAktif);
    }
}
