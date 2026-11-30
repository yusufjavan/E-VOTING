<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\PemilihRepository;
use App\Support\RegionalCssmora;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PemilihController extends Controller
{
    public function __construct(
        private readonly PemilihRepository $pemilihRepository,
    ) {}

    public function index(Request $request): View
    {
        $semuaPemilih = $this->enrichDenganRegion($this->pemilihRepository->semua());
        $filtered = $this->applyFilters($semuaPemilih, $request);

        $perPage = 8;
        $currentPage = max(1, (int) $request->integer('page', 1));
        $totalFiltered = $filtered->count();
        $items = $filtered->forPage($currentPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $items,
            $totalFiltered,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $partisipasi = $this->pemilihRepository->statistikPartisipasi();
        $totalSemua = (int) $partisipasi['total_pemilih'];
        $sudahMemilih = (int) $partisipasi['sudah_memilih'];
        $belumMemilih = (int) $partisipasi['belum_memilih'];
        $instansiTerwakili = $semuaPemilih
            ->where('status_aktif', true)
            ->pluck('asal_instansi')
            ->filter()
            ->unique()
            ->count();

        $persentaseSudah = (float) $partisipasi['persentase'];
        $persentaseBelum = $totalSemua > 0 ? round(100 - $persentaseSudah, 1) : 0.0;

        $selectedRegion = (string) $request->string('region')->trim();

        return view('admin.pemilih.index', [
            'pemilihPage' => $paginator,
            'exportData' => $filtered->values(),
            'statistik' => [
                'total_pemilih' => $totalSemua,
                'sudah_memilih' => $sudahMemilih,
                'belum_memilih' => $belumMemilih,
                'persentase_sudah' => $persentaseSudah,
                'persentase_belum' => $persentaseBelum,
                'total_region' => count(RegionalCssmora::regions()),
                'instansi_terwakili' => $instansiTerwakili,
            ],
            'regions' => RegionalCssmora::regions(),
            'instansiOptions' => RegionalCssmora::instansiUntukRegion($selectedRegion),
            'semuaInstansi' => RegionalCssmora::semuaInstansi(),
            'filters' => [
                'q' => (string) $request->string('q')->trim(),
                'region' => $selectedRegion,
                'instansi' => (string) $request->string('instansi')->trim(),
                'status_memilih' => (string) $request->string('status_memilih')->trim(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:32', Rule::unique('users', 'nim')],
            'nia_pbsb' => ['required', 'string', 'max:32', Rule::unique('users', 'nia_pbsb')],
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'angkatan' => ['required', 'string', 'max:10'],
            'asal_instansi' => ['required', 'string', 'max:150'],
            'status_aktif' => ['nullable', 'boolean'],
            'kode_akses' => ['nullable', 'string', 'max:64'],
        ]);

        // Tidak ada kredensial bersama: bila kosong, buat kode acak yang kuat.
        $kodeDiisi = ! empty($validated['kode_akses']);
        $kodeAkses = $kodeDiisi ? $validated['kode_akses'] : Str::upper(Str::random(12));

        $this->pemilihRepository->simpan([
            'nim' => $validated['nim'],
            'nia_pbsb' => $validated['nia_pbsb'],
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'angkatan' => $validated['angkatan'],
            'asal_instansi' => $validated['asal_instansi'],
            'status_aktif' => $request->boolean('status_aktif', true),
            'kode_akses' => $kodeAkses,
        ]);

        $pesan = $kodeDiisi
            ? 'Data pemilih berhasil ditambahkan.'
            : 'Data pemilih berhasil ditambahkan. Kode akses yang dibuat otomatis: '.$kodeAkses
                .' — catat sekarang, kode ini tidak dapat ditampilkan kembali.';

        return redirect()
            ->route('admin.pemilih.index')
            ->with('status', $pesan);
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:32', Rule::unique('users', 'nim')->ignore($id)],
            'nia_pbsb' => ['required', 'string', 'max:32', Rule::unique('users', 'nia_pbsb')->ignore($id)],
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'angkatan' => ['required', 'string', 'max:10'],
            'asal_instansi' => ['required', 'string', 'max:150'],
            'status_aktif' => ['nullable', 'boolean'],
            'kode_akses' => ['nullable', 'string', 'max:64'],
        ]);

        $payload = [
            'nim' => $validated['nim'],
            'nia_pbsb' => $validated['nia_pbsb'],
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'angkatan' => $validated['angkatan'],
            'asal_instansi' => $validated['asal_instansi'],
        ];

        if (! empty($validated['kode_akses'])) {
            $payload['kode_akses'] = $validated['kode_akses'];
        }

        $updated = $this->pemilihRepository->perbarui($id, $payload);

        if (! $updated) {
            return redirect()
                ->route('admin.pemilih.index')
                ->with('error', 'Data pemilih tidak ditemukan.');
        }

        return redirect()
            ->route('admin.pemilih.index')
            ->with('status', 'Data pemilih berhasil diperbarui.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        // Pemilih yang sudah memilih tidak boleh dihapus: suaranya sudah dihitung,
        // sehingga menghapusnya membuat suara masuk melebihi jumlah pemilih berhak.
        $pemilih = $this->pemilihRepository->cariById($id);

        if ($pemilih !== null && (bool) ($pemilih['sudah_memilih'] ?? false)) {
            return redirect()
                ->route('admin.pemilih.index')
                ->with('error', 'Pemilih yang sudah memilih tidak dapat dihapus agar data partisipasi tetap sesuai dengan suara masuk.');
        }

        $deleted = $this->pemilihRepository->hapus($id);

        return redirect()
            ->route('admin.pemilih.index')
            ->with($deleted ? 'status' : 'error', $deleted ? 'Data pemilih berhasil dihapus.' : 'Data pemilih tidak ditemukan.');
    }

    public function export(Request $request): StreamedResponse
    {
        $semuaPemilih = $this->enrichDenganRegion($this->pemilihRepository->semua());
        $filtered = $this->applyFilters($semuaPemilih, $request)->values();

        return response()->streamDownload(function () use ($filtered): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 agar Excel membaca karakter dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'NIM',
                'NIA PBSB',
                'Nama Lengkap',
                'Email',
                'Angkatan',
                'Asal Instansi',
                'Region',
                'Status Memilih',
            ]);

            foreach ($filtered as $index => $pemilih) {
                fputcsv($handle, [
                    $index + 1,
                    $pemilih['nim'] ?? '',
                    $pemilih['nia_pbsb'] ?? '',
                    $pemilih['nama'] ?? '',
                    $pemilih['email'] ?? '',
                    $pemilih['angkatan'] ?? '',
                    $pemilih['asal_instansi'] ?? '',
                    $pemilih['region_nama'] ?? '-',
                    ($pemilih['sudah_memilih'] ?? false) ? 'Sudah memilih' : 'Belum memilih',
                ]);
            }

            fclose($handle);
        }, 'data-pemilih-cssmora.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Tambahkan informasi region berdasarkan asal instansi pemilih.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    private function enrichDenganRegion(array $items): Collection
    {
        return collect($items)->map(function (array $pemilih): array {
            $region = RegionalCssmora::regionUntukInstansi($pemilih['asal_instansi'] ?? null);

            $pemilih['region_key'] = $region['key'] ?? null;
            $pemilih['region_kode'] = $region['kode'] ?? null;
            $pemilih['region_wilayah'] = $region['wilayah'] ?? null;
            $pemilih['region_nama'] = $region['nama'] ?? null;

            return $pemilih;
        });
    }

    /**
     * Terapkan filter pencarian, region, asal instansi, status akun, dan status memilih.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    private function applyFilters(Collection $items, Request $request): Collection
    {
        $q = mb_strtolower(trim((string) $request->string('q')));
        $region = trim((string) $request->string('region'));
        $instansi = mb_strtolower(trim((string) $request->string('instansi')));
        $statusMemilih = trim((string) $request->string('status_memilih'));

        return $items->filter(function (array $pemilih) use ($q, $region, $instansi, $statusMemilih): bool {
            if ($q !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    (string) ($pemilih['nama'] ?? ''),
                    (string) ($pemilih['nim'] ?? ''),
                    (string) ($pemilih['nia_pbsb'] ?? ''),
                    (string) ($pemilih['email'] ?? ''),
                    (string) ($pemilih['asal_instansi'] ?? ''),
                ]));

                if (! str_contains($haystack, $q)) {
                    return false;
                }
            }

            if ($region !== '' && ($pemilih['region_key'] ?? '') !== $region) {
                return false;
            }

            if ($instansi !== '' && mb_strtolower((string) ($pemilih['asal_instansi'] ?? '')) !== $instansi) {
                return false;
            }

            if ($statusMemilih === 'sudah' && ! (bool) ($pemilih['sudah_memilih'] ?? false)) {
                return false;
            }

            if ($statusMemilih === 'belum' && (bool) ($pemilih['sudah_memilih'] ?? false)) {
                return false;
            }

            return true;
        })->values();
    }
}
