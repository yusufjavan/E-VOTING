<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PengaturanRepository;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KandidatController extends Controller
{
    public function __construct(
        private readonly KandidatRepository $kandidatRepository,
        private readonly PengaturanRepository $pengaturanRepository,
        private readonly HasilSuaraRepository $hasilSuaraRepository,
    ) {}

    public function index(): View
    {
        $kandidat = $this->kandidatRepository->semua();

        $dipublikasikan = count(array_filter(
            $kandidat,
            fn (array $k): bool => ($k['status'] ?? 'draft') === 'dipublikasikan'
        ));

        $nomorBerikutnya = $kandidat === []
          ? 1
          : max(array_map(fn (array $k): int => (int) $k['nomor_urut'], $kandidat)) + 1;

        return view('admin.kandidat.index', [
            'kandidat' => $kandidat,
            'statistik' => [
                'total' => count($kandidat),
                'dipublikasikan' => $dipublikasikan,
                'draft' => count($kandidat) - $dipublikasikan,
            ],
            'terkunci' => $this->pemilihanBerlangsung(),
            'nomorBerikutnya' => $nomorBerikutnya,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->pemilihanBerlangsung()) {
            return $this->tolakKarenaTerkunci();
        }

        $data = $this->validasi($request, null);

        $this->kandidatRepository->simpan($data + ($this->simpanFoto($request) ?? []));

        return redirect()
            ->route('admin.kandidat.index')
            ->with('status', 'Kandidat berhasil ditambahkan.');
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        if ($this->pemilihanBerlangsung()) {
            return $this->tolakKarenaTerkunci();
        }

        $kandidat = $this->kandidatRepository->cariById($id);

        if ($kandidat === null) {
            return redirect()
                ->route('admin.kandidat.index')
                ->with('error', 'Data kandidat tidak ditemukan.');
        }

        $data = $this->validasi($request, $id);

        $foto = $this->simpanFoto($request);
        if ($foto !== null) {
            $this->hapusFoto($kandidat['foto_path'] ?? null);
            $data += $foto;
        }

        $this->kandidatRepository->perbarui($id, $data);

        return redirect()
            ->route('admin.kandidat.index')
            ->with('status', 'Data kandidat berhasil diperbarui.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        if ($this->pemilihanBerlangsung()) {
            return $this->tolakKarenaTerkunci();
        }

        $kandidat = $this->kandidatRepository->cariById($id);

        if ($kandidat === null) {
            return redirect()
                ->route('admin.kandidat.index')
                ->with('error', 'Data kandidat tidak ditemukan.');
        }

        if ($this->hasilSuaraRepository->suaraUntukKandidat($id) > 0) {
            return redirect()
                ->route('admin.kandidat.index')
                ->with('error', 'Kandidat sudah memiliki suara masuk sehingga tidak dapat dihapus. Ubah statusnya menjadi Draft jika ingin menyembunyikannya.');
        }

        $this->hapusFoto($kandidat['foto_path'] ?? null);
        $this->kandidatRepository->hapus($id);

        return redirect()
            ->route('admin.kandidat.index')
            ->with('status', 'Kandidat berhasil dihapus.');
    }

    /**
     * Data kandidat terkunci selama pemungutan suara berlangsung.
     */
    private function pemilihanBerlangsung(): bool
    {
        return $this->pengaturanRepository->statusPemilihan() === 'berlangsung';
    }

    private function tolakKarenaTerkunci(): RedirectResponse
    {
        return redirect()
            ->route('admin.kandidat.index')
            ->with('error', 'Data kandidat terkunci selama pemungutan suara berlangsung.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, int|string|null $abaikanId): array
    {
        $validated = $request->validate([
            'nomor_urut' => [
                'required',
                'integer',
                'min:1',
                'max:99',
                function (string $attribute, mixed $value, Closure $fail) use ($abaikanId): void {
                    $ada = $this->kandidatRepository->cariByNomorUrut((int) $value);

                    if ($ada !== null && (string) $ada['id'] !== (string) $abaikanId) {
                        $fail('Nomor urut sudah dipakai kandidat lain.');
                    }
                },
            ],
            'nama' => ['required', 'string', 'max:120'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'visi' => ['required', 'string', 'max:500'],
            'misi' => $this->aturanBaris('Misi'),
            'program_unggulan' => $this->aturanBaris('Program unggulan'),
            'status' => ['required', 'in:dipublikasikan,draft'],
        ]);

        return [
            'nomor_urut' => (int) $validated['nomor_urut'],
            'nama' => $validated['nama'],
            'visi' => $validated['visi'],
            'misi' => $this->barisKeArray($validated['misi']),
            'program_unggulan' => $this->barisKeArray($validated['program_unggulan']),
            'status' => $validated['status'],
        ];
    }

    /**
     * Aturan untuk textarea yang berisi satu butir per baris.
     *
     * @return array<int, mixed>
     */
    private function aturanBaris(string $label): array
    {
        return [
            'required',
            'string',
            function (string $attribute, mixed $value, Closure $fail) use ($label): void {
                $baris = $this->barisKeArray((string) $value);

                if ($baris === []) {
                    $fail($label.' wajib diisi minimal satu baris.');

                    return;
                }

                if (count($baris) > 10) {
                    $fail($label.' maksimal 10 baris.');
                }

                foreach ($baris as $teks) {
                    if (mb_strlen($teks) > 300) {
                        $fail('Setiap baris '.mb_strtolower($label).' maksimal 300 karakter.');

                        break;
                    }
                }
            },
        ];
    }

    /**
     * @return array<int, string>
     */
    private function barisKeArray(?string $teks): array
    {
        $baris = preg_split('/\R/u', (string) $teks) ?: [];

        return array_values(array_filter(
            array_map('trim', $baris),
            fn (string $b): bool => $b !== ''
        ));
    }

    /**
     * @return array{foto_url: string, foto_path: string}|null
     */
    private function simpanFoto(Request $request): ?array
    {
        $file = $request->file('foto');

        if ($file === null) {
            return null;
        }

        $path = $file->store('kandidat', 'public');

        return [
            'foto_url' => asset('storage/'.$path),
            'foto_path' => $path,
        ];
    }

    private function hapusFoto(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }
}
