<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\PengaturanRepository;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPengaturanTest extends TestCase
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

    private function repo(): PengaturanRepository
    {
        return app(PengaturanRepository::class);
    }

    private function atur(string $status, ?Carbon $mulai = null, ?Carbon $selesai = null): void
    {
        $this->repo()->perbaruiBanyak([
            'status_pemilihan' => $status,
            'waktu_mulai' => ($mulai ?? Carbon::now('Asia/Jakarta')->addDay())->format('Y-m-d H:i:s'),
            'waktu_selesai' => ($selesai ?? Carbon::now('Asia/Jakarta')->addDays(2))->format('Y-m-d H:i:s'),
        ]);
    }

    /** @return array<string, string> */
    private function formValid(): array
    {
        $mulai = Carbon::now('Asia/Jakarta')->addDay();

        return [
            'nama_pemilihan' => 'Pemilihan Ketua CSSMoRA',
            'periode_pemilihan' => '2026-2027',
            'deskripsi_pemilihan' => 'Pemilihan langsung, bebas, dan rahasia.',
            'tanggal_mulai' => $mulai->format('Y-m-d'),
            'waktu_mulai' => '08:00',
            'tanggal_selesai' => $mulai->format('Y-m-d'),
            'waktu_selesai' => '17:00',
        ];
    }

    public function test_non_admin_tidak_bisa_mengakses(): void
    {
        $pemilih = User::factory()->make(['id' => 10, 'role' => 'pemilih']);

        $this->actingAs($pemilih)->get('/admin/pengaturan')->assertForbidden();
        $this->actingAs($pemilih)->post('/admin/pengaturan/mulai')->assertForbidden();
    }

    public function test_admin_melihat_halaman_pengaturan(): void
    {
        $this->atur('belum_dimulai');

        $this->actingAs($this->admin())->get('/admin/pengaturan')
            ->assertOk()
            ->assertSee('Pengaturan Pemilihan')
            ->assertSee('Mulai pemungutan suara')
            ->assertSee('Tutup pemungutan suara');
    }

    public function test_simpan_berhasil_saat_belum_dimulai(): void
    {
        $this->atur('belum_dimulai');

        $this->actingAs($this->admin())->put('/admin/pengaturan', $this->formValid())
            ->assertRedirect('/admin/pengaturan')
            ->assertSessionHas('status');

        $this->assertSame('2026–2027', $this->repo()->ambil('periode_pemilihan'));
        $this->assertSame('Ahmad Fauzan', $this->repo()->ambil('diperbarui_oleh'));
    }

    public function test_simpan_ditolak_saat_pemilihan_berlangsung(): void
    {
        $this->atur('berlangsung', Carbon::now('Asia/Jakarta')->subHour(), Carbon::now('Asia/Jakarta')->addDay());

        $form = array_merge($this->formValid(), ['periode_pemilihan' => '2030-2031']);

        $this->actingAs($this->admin())->put('/admin/pengaturan', $form)
            ->assertRedirect('/admin/pengaturan')
            ->assertSessionHas('error');

        // Nilai tidak berubah: periode bawaan tetap 2026–2027, bukan 2030–2031.
        $this->assertSame('2026–2027', $this->repo()->ambil('periode_pemilihan'));
    }

    public function test_jadwal_tidak_valid_ditolak(): void
    {
        $this->atur('belum_dimulai');
        $admin = $this->admin();
        $besok = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');

        // Selesai sebelum mulai.
        $this->actingAs($admin)->put('/admin/pengaturan', array_merge($this->formValid(), [
            'tanggal_mulai' => $besok,
            'waktu_mulai' => '10:00',
            'tanggal_selesai' => $besok,
            'waktu_selesai' => '09:00',
        ]))->assertSessionHasErrors('tanggal_selesai');

        // Durasi kurang dari 60 menit.
        $this->actingAs($admin)->put('/admin/pengaturan', array_merge($this->formValid(), [
            'tanggal_mulai' => $besok,
            'waktu_mulai' => '10:00',
            'tanggal_selesai' => $besok,
            'waktu_selesai' => '10:30',
        ]))->assertSessionHasErrors('tanggal_selesai');

        // Durasi lebih dari 7 hari.
        $this->actingAs($admin)->put('/admin/pengaturan', array_merge($this->formValid(), [
            'tanggal_selesai' => Carbon::now('Asia/Jakarta')->addDays(10)->format('Y-m-d'),
        ]))->assertSessionHasErrors('tanggal_selesai');

        // Mulai di masa lalu.
        $this->actingAs($admin)->put('/admin/pengaturan', array_merge($this->formValid(), [
            'tanggal_mulai' => Carbon::now('Asia/Jakarta')->subDays(2)->format('Y-m-d'),
        ]))->assertSessionHasErrors('tanggal_mulai');

        // Periode tidak berurutan.
        $this->actingAs($admin)->put('/admin/pengaturan', array_merge($this->formValid(), [
            'periode_pemilihan' => '2026-2030',
        ]))->assertSessionHasErrors('periode_pemilihan');
    }

    public function test_mulai_berhasil_dan_mengunci_pengaturan(): void
    {
        $this->atur('belum_dimulai', Carbon::now('Asia/Jakarta')->addHour(), Carbon::now('Asia/Jakarta')->addDay());

        $this->actingAs($this->admin())->post('/admin/pengaturan/mulai', ['konfirmasi_mulai' => '1'])
            ->assertSessionHas('status');

        $this->assertSame('berlangsung', $this->repo()->statusPemilihan());
        $this->assertTrue($this->repo()->apakahPemilihanDibuka());
    }

    public function test_mulai_wajib_konfirmasi(): void
    {
        $this->atur('belum_dimulai', Carbon::now('Asia/Jakarta')->addHour(), Carbon::now('Asia/Jakarta')->addDay());

        $this->actingAs($this->admin())->post('/admin/pengaturan/mulai')
            ->assertSessionHasErrors('konfirmasi_mulai');

        $this->assertSame('belum_dimulai', $this->repo()->statusPemilihan());
    }

    public function test_mulai_ditolak_jika_tenggat_kurang_dari_durasi_minimal(): void
    {
        $this->atur('belum_dimulai', Carbon::now('Asia/Jakarta')->subHour(), Carbon::now('Asia/Jakarta')->addMinutes(20));

        $this->actingAs($this->admin())->post('/admin/pengaturan/mulai', ['konfirmasi_mulai' => '1'])
            ->assertSessionHas('error');

        $this->assertSame('belum_dimulai', $this->repo()->statusPemilihan());
    }

    public function test_tutup_dini_wajib_konfirmasi_dan_alasan(): void
    {
        $this->atur('berlangsung', Carbon::now('Asia/Jakarta')->subHour(), Carbon::now('Asia/Jakarta')->addDay());
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/pengaturan/tutup', ['konfirmasi' => 'salah', 'alasan' => 'Alasan yang cukup panjang'])
            ->assertSessionHasErrors('konfirmasi');

        $this->actingAs($admin)->post('/admin/pengaturan/tutup', ['konfirmasi' => 'TUTUP', 'alasan' => 'pendek'])
            ->assertSessionHasErrors('alasan');

        $this->assertSame('berlangsung', $this->repo()->statusPemilihan());

        $this->actingAs($admin)->post('/admin/pengaturan/tutup', ['konfirmasi' => 'TUTUP', 'alasan' => 'Gangguan jaringan di beberapa regional'])
            ->assertSessionHas('status');

        $this->assertSame('selesai', $this->repo()->statusPemilihan());
        $this->assertFalse($this->repo()->apakahPemilihanDibuka());
        $this->assertFalse((bool) $this->repo()->ambil('hasil_terverifikasi'));
    }

    public function test_pemilihan_selesai_tidak_dapat_dibuka_kembali(): void
    {
        $this->atur('selesai', Carbon::now('Asia/Jakarta')->subDays(2), Carbon::now('Asia/Jakarta')->subDay());

        $this->actingAs($this->admin())->post('/admin/pengaturan/mulai', ['konfirmasi_mulai' => '1'])
            ->assertSessionHas('error');

        $this->assertSame('selesai', $this->repo()->statusPemilihan());
    }

    public function test_pemilihan_otomatis_selesai_setelah_tenggat(): void
    {
        $this->atur('berlangsung', Carbon::now('Asia/Jakarta')->subDays(2), Carbon::now('Asia/Jakarta')->subMinute());

        $this->assertSame('selesai', $this->repo()->statusPemilihan());
        $this->assertFalse($this->repo()->apakahPemilihanDibuka());
    }

    public function test_riwayat_kontrol_dicatat(): void
    {
        $this->atur('belum_dimulai', Carbon::now('Asia/Jakarta')->addHour(), Carbon::now('Asia/Jakarta')->addDay());

        $this->actingAs($this->admin())->post('/admin/pengaturan/mulai', ['konfirmasi_mulai' => '1']);

        $riwayat = $this->repo()->ambil('riwayat_kontrol');
        $this->assertNotEmpty($riwayat);
        $this->assertSame('mulai', end($riwayat)['aksi']);
        $this->assertSame('Ahmad Fauzan', end($riwayat)['oleh']);
    }
}
