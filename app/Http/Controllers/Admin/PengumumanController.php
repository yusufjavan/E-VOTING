<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PengumumanController extends Controller
{
    public function __construct(
        private readonly PengumumanRepository $pengumumanRepo,
        private readonly PengaturanRepository $pengaturanRepo,
    ) {
    }

    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'footer' ? 'footer' : 'beranda';
        $pengumuman = $this->pengumumanRepo->semua();
        $pengaturan = $this->pengaturanRepo->semua();
        $jumlahTampil = collect($pengumuman)->where('aktif', true)->count();
        $maksTampil = 3;
        $kategori = ['Informasi', 'Jadwal', 'Aturan', 'Pengumuman'];

        return view('admin.pengumuman.index', compact(
            'tab',
            'pengumuman',
            'pengaturan',
            'jumlahTampil',
            'maksTampil',
            'kategori',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['nullable', 'date'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $this->pengumumanRepo->simpan([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'kategori' => $validated['kategori'] ?? 'Informasi',
            'dipublikasikan_pada' => Carbon::parse($validated['tanggal'] ?? now(), 'Asia/Jakarta')->toIso8601String(),
            'aktif' => $request->boolean('aktif', true),
        ]);

        return redirect()->route('admin.pengumuman.index')->with('status', 'Pengumuman berhasil ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['nullable', 'date'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $this->pengumumanRepo->perbarui($id, [
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'kategori' => $validated['kategori'] ?? 'Informasi',
            'dipublikasikan_pada' => Carbon::parse($validated['tanggal'] ?? now(), 'Asia/Jakarta')->toIso8601String(),
            'aktif' => $request->boolean('aktif'),
        ]);

        return redirect()->route('admin.pengumuman.index')->with('status', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->pengumumanRepo->hapus($id);

        return redirect()->route('admin.pengumuman.index')->with('status', 'Pengumuman berhasil dihapus.');
    }

    public function banner(Request $request): RedirectResponse
    {
        $this->pengaturanRepo->perbaruiBanyak([
            'tampilkan_banner' => $request->boolean('tampilkan_banner'),
        ]);

        return redirect()->route('admin.pengumuman.index')->with('status', 'Pengaturan banner beranda berhasil disimpan.');
    }

    public function footer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'footer_nama_situs' => ['nullable', 'string', 'max:60'],
            'tagline_footer' => ['nullable', 'string', 'max:80'],
            'footer_hak_cipta' => ['nullable', 'string', 'max:160'],
            'footer_tautan_nama_1' => ['nullable', 'string', 'max:40'],
            'footer_tautan_nama_2' => ['nullable', 'string', 'max:40'],
            'footer_tautan_nama_3' => ['nullable', 'string', 'max:40'],
            'link_tentang' => ['nullable', 'string', 'max:200'],
            'link_bantuan' => ['nullable', 'string', 'max:200'],
            'link_kontak' => ['nullable', 'string', 'max:200'],
            'link_youtube' => ['nullable', 'string', 'max:200'],
            'link_instagram' => ['nullable', 'string', 'max:200'],
            'email_kontak' => ['nullable', 'email', 'max:120'],
        ]);

        $this->pengaturanRepo->perbaruiBanyak($validated);

        return redirect()->route('admin.pengumuman.index', ['tab' => 'footer'])->with('status', 'Pengaturan footer berhasil disimpan.');
    }
}
