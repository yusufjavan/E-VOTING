<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Database\Seeders\PengumumanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPengumumanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(PengumumanSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->make(['id' => 1, 'name' => 'Ahmad Fauzan', 'role' => 'admin']);
    }

    private function pengumuman(): PengumumanRepository
    {
        return app(PengumumanRepository::class);
    }

    private function pengaturan(): PengaturanRepository
    {
        return app(PengaturanRepository::class);
    }

    /** @return array<string, mixed> */
    private function formInformasi(array $ganti = []): array
    {
        return array_merge([
            'judul' => 'Informasi Jadwal Pemilihan',
            'isi' => 'Pemilihan dibuka pukul 08.00 WIB.',
            'kategori' => 'Informasi',
            'tanggal' => '2026-11-28',
            'aktif' => '1',
        ], $ganti);
    }

    public function test_non_admin_tidak_bisa_mengakses(): void
    {
        $pemilih = User::factory()->make(['id' => 10, 'role' => 'pemilih']);

        $this->actingAs($pemilih)->get('/admin/pengumuman')->assertForbidden();
        $this->actingAs($pemilih)->put('/admin/pengumuman/footer')->assertForbidden();
    }

    public function test_admin_melihat_kedua_tab(): void
    {
        $this->actingAs($this->admin())->get('/admin/pengumuman')
            ->assertOk()
            ->assertSee('Pengumuman terbaru')
            ->assertSee('Banner informasi')
            ->assertSee('Informasi Jadwal Pemilihan Ketua CSSMoRA');

        $this->actingAs($this->admin())->get('/admin/pengumuman?tab=footer')
            ->assertOk()
            ->assertSee('Identitas footer')
            ->assertSee('Tautan footer')
            ->assertSee('Media sosial dan kontak');
    }

    public function test_tambah_edit_dan_hapus_informasi(): void
    {
        $admin = $this->actingAs($this->admin());
        $awal = count($this->pengumuman()->semua());

        $admin->post('/admin/pengumuman', $this->formInformasi())
            ->assertRedirect('/admin/pengumuman')
            ->assertSessionHas('status');

        $this->assertCount($awal + 1, $this->pengumuman()->semua());
        $baru = collect($this->pengumuman()->semua())->firstWhere('judul', 'Informasi Jadwal Pemilihan');
        $this->assertNotNull($baru);

        $admin->put('/admin/pengumuman/'.$baru['id'], $this->formInformasi(['judul' => 'Judul Diperbarui', 'aktif' => '0']))
            ->assertSessionHas('status');

        $diperbarui = $this->pengumuman()->cariById($baru['id']);
        $this->assertSame('Judul Diperbarui', $diperbarui['judul']);
        $this->assertFalse($diperbarui['aktif']);

        $admin->delete('/admin/pengumuman/'.$baru['id'])->assertSessionHas('status');
        $this->assertNull($this->pengumuman()->cariById($baru['id']));
    }

    public function test_validasi_informasi(): void
    {
        $admin = $this->actingAs($this->admin());

        $admin->post('/admin/pengumuman', $this->formInformasi(['judul' => '']))->assertSessionHasErrors('judul');
        $admin->post('/admin/pengumuman', $this->formInformasi(['isi' => str_repeat('a', 501)]))->assertSessionHasErrors('isi');
        $admin->post('/admin/pengumuman', $this->formInformasi(['kategori' => 'Lainnya']))->assertSessionHasErrors('kategori');
        $admin->post('/admin/pengumuman', $this->formInformasi(['tanggal' => '28-11-2026']))->assertSessionHasErrors('tanggal');
    }

    public function test_jumlah_informasi_tampil_dibatasi(): void
    {
        $admin = $this->actingAs($this->admin());

        // Bawaan sudah 3 aktif; tambah 2 lagi sampai batas maksimal (5).
        foreach (range(1, 2) as $n) {
            $admin->post('/admin/pengumuman', $this->formInformasi(['judul' => "Info $n"]))->assertSessionHasNoErrors();
        }

        $admin->post('/admin/pengumuman', $this->formInformasi(['judul' => 'Info keenam']))
            ->assertSessionHasErrors('aktif');

        // Disimpan sebagai tersembunyi tetap boleh.
        $admin->post('/admin/pengumuman', $this->formInformasi(['judul' => 'Info draft', 'aktif' => '0']))
            ->assertSessionHasNoErrors();
    }

    public function test_banner_dapat_diubah_dan_disembunyikan_dari_beranda(): void
    {
        $admin = $this->actingAs($this->admin());

        $admin->put('/admin/pengumuman/banner', [
            'judul_cta' => 'Judul Banner Baru',
            'deskripsi_cta' => 'Deskripsi banner baru.',
            'tampilkan_banner' => '1',
        ])->assertSessionHas('status');

        $this->get('/')->assertOk()->assertSee('Judul Banner Baru');

        $admin->put('/admin/pengumuman/banner', [
            'judul_cta' => 'Judul Banner Baru',
            'deskripsi_cta' => 'Deskripsi banner baru.',
            'tampilkan_banner' => '0',
        ])->assertSessionHas('status');

        $this->get('/')->assertOk()->assertDontSee('Judul Banner Baru');
    }

    public function test_footer_tersimpan_dan_tampil_di_beranda(): void
    {
        $this->actingAs($this->admin())->put('/admin/pengumuman/footer', [
            'footer_nama_situs' => 'CSSMoRA E-VOTING',
            'tagline_footer' => 'Tagline Uji Footer',
            'footer_hak_cipta' => 'Hak cipta uji 2026',
            'footer_tautan_nama_1' => 'Tentang Kami',
            'footer_tautan_nama_2' => 'Bantuan',
            'footer_tautan_nama_3' => 'Kontak',
            'link_tentang' => '/tentang',
            'link_bantuan' => 'https://contoh.test/bantuan',
            'link_kontak' => '/kontak',
            'link_youtube' => 'https://youtube.com/@cssmora',
            'link_instagram' => '',
            'email_kontak' => 'halo@cssmora.test',
        ])->assertRedirect('/admin/pengumuman?tab=footer')->assertSessionHas('status');

        $this->get('/')->assertOk()
            ->assertSee('Tagline Uji Footer')
            ->assertSee('Hak cipta uji 2026')
            ->assertSee('Tentang Kami')
            ->assertSee('https://youtube.com/@cssmora', false)
            ->assertSee('mailto:halo@cssmora.test', false)
            ->assertDontSee('aria-label="Instagram"', false);
    }

    public function test_ikon_footer_disembunyikan_jika_kolom_kosong(): void
    {
        $this->pengaturan()->perbaruiBanyak(['link_youtube' => '', 'link_instagram' => '', 'email_kontak' => '']);

        $this->get('/')->assertOk()
            ->assertDontSee('aria-label="YouTube"', false)
            ->assertDontSee('aria-label="Instagram"', false)
            ->assertDontSee('aria-label="Email"', false);
    }

    public function test_url_footer_berbahaya_ditolak(): void
    {
        $this->actingAs($this->admin())->put('/admin/pengumuman/footer', [
            'footer_nama_situs' => 'CSSMoRA E-VOTING',
            'tagline_footer' => 'Tagline',
            'footer_hak_cipta' => 'Hak cipta',
            'link_tentang' => 'javascript:alert(1)',
            'link_youtube' => 'javascript:alert(1)',
            'email_kontak' => 'bukan-email',
        ])->assertSessionHasErrors(['link_tentang', 'link_youtube', 'email_kontak']);
    }
}
