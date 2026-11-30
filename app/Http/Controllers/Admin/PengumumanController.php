<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PengumumanController extends Controller
{
    /** Jumlah maksimal pengumuman yang boleh tampil di beranda sekaligus. */
    public const MAKS_TAMPIL = 5;

    public const KATEGORI = ['Informasi', 'Penting', 'Pengingat'];

    private const ZONA_WAKTU = 'Asia/Jakarta';

    public function __construct(
        private readonly PengumumanRepository $pengumumanRepository,
        private readonly PengaturanRepository $pengaturanRepository,
    ) {}

    public function index(Request $request): View
    {
        $pengumuman = $this->pengumumanRepository->semua();

        return view('admin.pengumuman.index', [
            'tab' => $request->query('tab') === 'footer' ? 'footer' : 'beranda',
            'pengumuman' => $pengumuman,
            'jumlahTampil' => $this->hitungAktif($pengumuman),
            'maksTampil' => self::MAKS_TAMPIL,
            'kategori' => self::KATEGORI,
            'pengaturan' => $this->pengaturanRepository->semua(),
        ]);
    }

    /* ───────────── Pengumuman ───────────── */

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasiPengumuman($request);
        $this->pastikanKuota($data['aktif'], null);

        $this->pengumumanRepository->simpan([
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'kategori' => $data['kategori'],
            'dipublikasikan_pada' => $this->waktu($data['tanggal'], null),
            'aktif' => $data['aktif'],
        ]);

        return $this->kembali('Informasi berhasil ditambahkan.');
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $ada = $this->pengumumanRepository->cariById($id);

        if ($ada === null) {
            return $this->kembali(null, 'Informasi tidak ditemukan.');
        }

        $data = $this->validasiPengumuman($request);
        $this->pastikanKuota($data['aktif'], $id);

        $this->pengumumanRepository->perbarui($id, [
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'kategori' => $data['kategori'],
            // Jam tetap dipertahankan; hanya tanggal yang diubah.
            'dipublikasikan_pada' => $this->waktu($data['tanggal'], $ada['dipublikasikan_pada'] ?? null),
            'aktif' => $data['aktif'],
        ]);

        return $this->kembali('Informasi berhasil diperbarui.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        if (! $this->pengumumanRepository->hapus($id)) {
            return $this->kembali(null, 'Informasi tidak ditemukan.');
        }

        return $this->kembali('Informasi berhasil dihapus.');
    }

    /* ───────────── Banner informasi ───────────── */

    public function perbaruiBanner(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul_cta' => ['required', 'string', 'max:80'],
            'deskripsi_cta' => ['required', 'string', 'max:200'],
            'tampilkan_banner' => ['required', 'boolean'],
        ], [
            'judul_cta.required' => 'Judul banner wajib diisi.',
            'deskripsi_cta.required' => 'Deskripsi banner wajib diisi.',
        ]);

        $this->pengaturanRepository->perbaruiBanyak([
            'judul_cta' => trim($data['judul_cta']),
            'deskripsi_cta' => trim($data['deskripsi_cta']),
            'tampilkan_banner' => $request->boolean('tampilkan_banner'),
        ]);

        return $this->kembali('Banner informasi berhasil disimpan.');
    }

    /* ───────────── Footer ───────────── */

    public function perbaruiFooter(Request $request): RedirectResponse
    {
        // Hanya path internal ("/tentang"), "#", atau http(s). Skema lain (mis. javascript:) ditolak.
        $tautan = ['nullable', 'string', 'max:200', 'regex:/^(\/[^\s]*|#|https?:\/\/[^\s]+)$/i'];

        $data = $request->validate([
            'footer_nama_situs' => ['required', 'string', 'max:60'],
            'tagline_footer' => ['required', 'string', 'max:80'],
            'footer_hak_cipta' => ['required', 'string', 'max:160'],
            'footer_tautan_nama_1' => ['nullable', 'string', 'max:40'],
            'footer_tautan_nama_2' => ['nullable', 'string', 'max:40'],
            'footer_tautan_nama_3' => ['nullable', 'string', 'max:40'],
            'link_tentang' => $tautan,
            'link_bantuan' => $tautan,
            'link_kontak' => $tautan,
            'link_youtube' => ['nullable', 'url:http,https', 'max:200'],
            'link_instagram' => ['nullable', 'url:http,https', 'max:200'],
            'email_kontak' => ['nullable', 'email', 'max:120'],
        ], [
            'link_tentang.regex' => 'Gunakan path seperti /tentang atau URL yang diawali http(s)://.',
            'link_bantuan.regex' => 'Gunakan path seperti /bantuan atau URL yang diawali http(s)://.',
            'link_kontak.regex' => 'Gunakan path seperti /kontak atau URL yang diawali http(s)://.',
            'link_youtube.url' => 'URL YouTube harus diawali http:// atau https://.',
            'link_instagram.url' => 'URL Instagram harus diawali http:// atau https://.',
            'email_kontak.email' => 'Alamat email tidak valid.',
        ]);

        // Kolom kosong disimpan sebagai string kosong (= disembunyikan di footer).
        $this->pengaturanRepository->perbaruiBanyak(
            array_map(fn (?string $nilai): string => trim((string) $nilai), $data)
        );

        return redirect()
            ->route('admin.pengumuman.index', ['tab' => 'footer'])
            ->with('status', 'Footer berhasil disimpan dan berlaku untuk seluruh halaman.');
    }

    /* ───────────── Utilitas ───────────── */

    /**
     * @return array{judul: string, isi: string, kategori: string, tanggal: string, aktif: bool}
     */
    private function validasiPengumuman(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:120'],
            'isi' => ['required', 'string', 'max:500'],
            'kategori' => ['required', Rule::in(self::KATEGORI)],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'aktif' => ['required', 'boolean'],
        ], [
            'judul.required' => 'Judul informasi wajib diisi.',
            'isi.required' => 'Isi informasi wajib diisi.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
        ]);

        return [
            'judul' => trim($data['judul']),
            'isi' => trim($data['isi']),
            'kategori' => $data['kategori'],
            'tanggal' => $data['tanggal'],
            'aktif' => $request->boolean('aktif'),
        ];
    }

    /**
     * Batasi jumlah pengumuman yang tampil di beranda.
     */
    private function pastikanKuota(bool $aktif, int|string|null $abaikanId): void
    {
        if (! $aktif) {
            return;
        }

        $lain = array_filter(
            $this->pengumumanRepository->semua(),
            fn (array $p): bool => $abaikanId === null || (string) $p['id'] !== (string) $abaikanId
        );

        if ($this->hitungAktif($lain) >= self::MAKS_TAMPIL) {
            throw ValidationException::withMessages([
                'aktif' => 'Maksimal '.self::MAKS_TAMPIL.' informasi dapat ditampilkan di beranda. Sembunyikan salah satu terlebih dahulu.',
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     */
    private function hitungAktif(array $daftar): int
    {
        return count(array_filter($daftar, fn (array $p): bool => (bool) ($p['aktif'] ?? false)));
    }

    private function waktu(string $tanggal, ?string $waktuLama): string
    {
        $jam = $waktuLama !== null
          ? Carbon::parse($waktuLama)->setTimezone(self::ZONA_WAKTU)->format('H:i:s')
          : Carbon::now(self::ZONA_WAKTU)->format('H:i:s');

        return Carbon::createFromFormat('Y-m-d H:i:s', $tanggal.' '.$jam, self::ZONA_WAKTU)->toIso8601String();
    }

    private function kembali(?string $status, ?string $error = null): RedirectResponse
    {
        $redirect = redirect()->route('admin.pengumuman.index');

        return $error !== null ? $redirect->with('error', $error) : $redirect->with('status', $status);
    }
}
