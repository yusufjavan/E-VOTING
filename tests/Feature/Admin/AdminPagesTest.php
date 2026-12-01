<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_pages_render_without_error_for_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => null,
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.pemilih.index'))->assertOk();
        $this->get(route('admin.pemilih.export'))->assertOk();
        $this->get(route('admin.kandidat.index'))->assertOk();
        $this->get(route('admin.hasil.index'))->assertOk();
        $this->get(route('admin.hasil.pratinjau'))->assertOk();
        $this->get(route('admin.hasil.ekspor-pdf'))->assertOk();
        $this->get(route('admin.pengaturan.index'))->assertOk();
        $this->get(route('admin.pengumuman.index'))->assertOk();
        $this->get(route('admin.pengumuman.index', ['tab' => 'footer']))->assertOk();
    }

    public function test_admin_can_start_and_close_election_without_riwayat_error(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => null,
        ]);

        $this->actingAs($admin);

        $this->post(route('admin.pengaturan.mulai'))
            ->assertRedirect(route('admin.pengaturan.index'));
        $this->get(route('admin.pengaturan.index'))->assertOk();

        $this->post(route('admin.pengaturan.tutup'), [
            'konfirmasi' => 'TUTUP PEMILIHAN',
            'alasan' => 'Selesai tepat waktu',
        ])->assertRedirect(route('admin.pengaturan.index'));

        $this->get(route('admin.pengaturan.index'))->assertOk();
    }
}
