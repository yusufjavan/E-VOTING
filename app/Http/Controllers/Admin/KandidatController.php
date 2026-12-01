<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\KandidatRepository;
use App\Repositories\PengaturanRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KandidatController extends Controller
{
    public function __construct(
        private readonly KandidatRepository $kandidatRepo,
        private readonly PengaturanRepository $pengaturanRepo,
    ) {
    }

    public function index(): View
    {
        $kandidat = $this->kandidatRepo->semua();
        $terkunci = $this->pengaturanRepo->statusPemilihan() !== 'belum_dimulai';

        $maxNomor = collect($kandidat)->max('nomor_urut') ?? 0;
        $nomorBerikutnya = (int) $maxNomor + 1;

        $dipublikasikan = collect($kandidat)->whereIn('status', ['dipublikasikan', 'aktif'])->count();
        $statistik = [
            'total' => count($kandidat),
            'dipublikasikan' => $dipublikasikan,
            'draft' => max(0, count($kandidat) - $dipublikasikan),
        ];

        return view('admin.kandidat.index', compact(
            'kandidat',
            'terkunci',
            'nomorBerikutnya',
            'statistik',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->pengaturanRepo->statusPemilihan() !== 'belum_dimulai') {
            return back()->with('error', 'Data kandidat terkunci saat pemilihan berlangsung atau selesai.');
        }

        $validated = $this->validateKandidat($request);
        $this->kandidatRepo->simpan($this->toPayload($validated, $request));

        return redirect()->route('admin.kandidat.index')->with('status', 'Kandidat berhasil ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        if ($this->pengaturanRepo->statusPemilihan() !== 'belum_dimulai') {
            return back()->with('error', 'Data kandidat terkunci saat pemilihan berlangsung atau selesai.');
        }

        $validated = $this->validateKandidat($request);
        $this->kandidatRepo->perbarui($id, $this->toPayload($validated, $request));

        return redirect()->route('admin.kandidat.index')->with('status', 'Data kandidat berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        if ($this->pengaturanRepo->statusPemilihan() !== 'belum_dimulai') {
            return back()->with('error', 'Data kandidat terkunci saat pemilihan berlangsung atau selesai.');
        }

        $this->kandidatRepo->hapus($id);

        return redirect()->route('admin.kandidat.index')->with('status', 'Kandidat berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateKandidat(Request $request): array
    {
        return $request->validate([
            'nomor_urut' => ['required', 'integer', 'min:1'],
            'nama' => ['required', 'string', 'max:150'],
            'visi' => ['required', 'string'],
            'misi' => ['required', 'string'],
            'program_unggulan' => ['nullable', 'string'],
            'status' => ['required', 'in:dipublikasikan,aktif,draft'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function toPayload(array $validated, Request $request): array
    {
        $splitLines = fn (?string $text): array => array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text) ?: []),
            fn (string $line): bool => $line !== ''
        ));

        $payload = [
            'nomor_urut' => (int) $validated['nomor_urut'],
            'nama' => $validated['nama'],
            'visi' => $validated['visi'],
            'misi' => $splitLines($validated['misi']),
            'program_unggulan' => $splitLines($validated['program_unggulan'] ?? ''),
            'status' => $validated['status'],
        ];

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('kandidat', 'public');
            $payload['foto_path'] = $path;
            $payload['foto_url'] = '/storage/' . ltrim($path, '/');
        }

        return $payload;
    }
}
