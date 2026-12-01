<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PemilihController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'instansi' => trim((string) $request->query('instansi', '')),
            'region' => trim((string) $request->query('region', '')),
            'status_memilih' => trim((string) $request->query('status_memilih', '')),
        ];

        $hasAsalInstansi = Schema::hasColumn('users', 'asal_instansi');
        $instansiCol = $hasAsalInstansi ? 'asal_instansi' : 'universitas';

        $baseQuery = User::query()->where('role', 'pemilih');

        $totalPemilih = (clone $baseQuery)->count();
        $sudahMemilih = (clone $baseQuery)->where('sudah_memilih', true)->count();
        $belumMemilih = max(0, $totalPemilih - $sudahMemilih);
        $persentaseSudah = $totalPemilih > 0 ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0.0;
        $persentaseBelum = $totalPemilih > 0 ? round(100 - $persentaseSudah, 1) : 0.0;

        $instansiOptions = User::query()
            ->where('role', 'pemilih')
            ->whereNotNull($instansiCol)
            ->where($instansiCol, '!=', '')
            ->distinct()
            ->orderBy($instansiCol)
            ->pluck($instansiCol)
            ->all();

        $statistik = [
            'total_pemilih' => $totalPemilih,
            'sudah_memilih' => $sudahMemilih,
            'belum_memilih' => $belumMemilih,
            'persentase_sudah' => $persentaseSudah,
            'persentase_belum' => $persentaseBelum,
            'total_region' => 0,
            'instansi_terwakili' => count($instansiOptions),
        ];

        $query = $this->filteredQuery($filters, $instansiCol);

        $pemilihPage = (clone $query)
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $u): array => $this->mapVoter($u, $instansiCol));

        $exportData = (clone $query)
            ->orderBy('id')
            ->get()
            ->map(fn (User $u): array => $this->mapVoter($u, $instansiCol));

        return view('admin.pemilih.index', [
            'pemilihPage' => $pemilihPage,
            'exportData' => $exportData,
            'filters' => $filters,
            'statistik' => $statistik,
            'instansiOptions' => $instansiOptions,
            'regions' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nia_pbsb' => ['required', 'string', 'max:32', 'unique:users,nia_pbsb'],
            'angkatan' => ['nullable', 'string', 'max:10'],
            'asal_instansi' => ['nullable', 'string', 'max:150'],
            'kode_akses' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $data = [
            'name' => $validated['nama'],
            'nia_pbsb' => $validated['nia_pbsb'],
            'email' => null,
            'angkatan' => $validated['angkatan'] ?? null,
            'universitas' => $validated['asal_instansi'] ?? null,
            'password' => Hash::make($validated['kode_akses']),
            'role' => 'pemilih',
            'sudah_memilih' => false,
        ];

        if (Schema::hasColumn('users', 'asal_instansi')) {
            $data['asal_instansi'] = $validated['asal_instansi'] ?? null;
        }

        User::query()->create($data);

        return redirect()->route('admin.pemilih.index')->with('status', 'Pemilih baru berhasil ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = User::query()->where('role', 'pemilih')->findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nia_pbsb' => ['required', 'string', 'max:32', Rule::unique('users', 'nia_pbsb')->ignore($user->id)],
            'angkatan' => ['nullable', 'string', 'max:10'],
            'asal_instansi' => ['nullable', 'string', 'max:150'],
            'kode_akses' => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        $data = [
            'name' => $validated['nama'],
            'nia_pbsb' => $validated['nia_pbsb'],
            'angkatan' => $validated['angkatan'] ?? null,
            'universitas' => $validated['asal_instansi'] ?? null,
        ];

        if (Schema::hasColumn('users', 'asal_instansi')) {
            $data['asal_instansi'] = $validated['asal_instansi'] ?? null;
        }

        if (! empty($validated['kode_akses'])) {
            $data['password'] = Hash::make($validated['kode_akses']);
        }

        $user->update($data);

        return redirect()->route('admin.pemilih.index')->with('status', 'Data pemilih berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = User::query()->where('role', 'pemilih')->findOrFail($id);
        $user->delete();

        return redirect()->route('admin.pemilih.index')->with('status', 'Data pemilih berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'instansi' => trim((string) $request->query('instansi', '')),
            'region' => trim((string) $request->query('region', '')),
            'status_memilih' => trim((string) $request->query('status_memilih', '')),
        ];

        $format = strtolower((string) $request->query('format', 'csv'));
        $instansiCol = Schema::hasColumn('users', 'asal_instansi') ? 'asal_instansi' : 'universitas';
        $rows = $this->filteredQuery($filters, $instansiCol)->orderBy('id')->get();

        if ($format === 'excel') {
            return response()->streamDownload(function () use ($rows, $instansiCol): void {
                echo "\xEF\xBB\xBF";
                echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>';
                echo 'table{border-collapse:collapse;font-family:Arial,sans-serif;font-size:12px;}';
                echo 'th{background-color:#FDE047;color:#071A3E;font-weight:bold;border:1px solid #94A3B8;padding:8px 10px;text-align:center;}';
                echo 'td{border:1px solid #94A3B8;padding:6px 10px;text-align:center;}';
                echo '.text-cell{mso-number-format:"\@";}';
                echo '</style></head><body><table><thead><tr>';
                echo '<th>No</th><th>Nama Lengkap</th><th>NIA PBSB</th><th>Angkatan</th><th>Asal Instansi</th><th>Status Memilih</th>';
                echo '</tr></thead><tbody>';

                foreach ($rows as $idx => $user) {
                    $status = $user->sudah_memilih ? 'Sudah memilih' : 'Belum memilih';
                    echo '<tr>';
                    echo '<td>' . ($idx + 1) . '</td>';
                    echo '<td>' . e((string) $user->name) . '</td>';
                    echo '<td class="text-cell">' . e((string) ($user->nia_pbsb ?? '')) . '</td>';
                    echo '<td class="text-cell">' . e((string) ($user->angkatan ?? '')) . '</td>';
                    echo '<td>' . e((string) ($user->{$instansiCol} ?? '')) . '</td>';
                    echo '<td>' . e($status) . '</td>';
                    echo '</tr>';
                }

                echo '</tbody></table></body></html>';
            }, 'data-pemilih.xls', ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($rows, $instansiCol): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'Nama Lengkap', 'NIA PBSB', 'Angkatan', 'Asal Instansi', 'Status Memilih']);

            foreach ($rows as $idx => $user) {
                fputcsv($out, [
                    $idx + 1,
                    $user->name,
                    $user->nia_pbsb ?? '',
                    $user->angkatan ?? '',
                    $user->{$instansiCol} ?? '',
                    $user->sudah_memilih ? 'Sudah memilih' : 'Belum memilih',
                ]);
            }

            fclose($out);
        }, 'data-pemilih.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredQuery(array $filters, string $instansiCol)
    {
        return User::query()
            ->where('role', 'pemilih')
            ->when($filters['q'] !== '', function ($q) use ($filters): void {
                $term = '%' . $filters['q'] . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('nia_pbsb', 'like', $term);
                });
            })
            ->when($filters['instansi'] !== '', fn ($q) => $q->where($instansiCol, $filters['instansi']))
            ->when($filters['status_memilih'] === 'sudah', fn ($q) => $q->where('sudah_memilih', true))
            ->when($filters['status_memilih'] === 'belum', fn ($q) => $q->where('sudah_memilih', false));
    }

    /**
     * @return array<string, mixed>
     */
    private function mapVoter(User $u, string $instansiCol): array
    {
        return [
            'id' => $u->id,
            'nama' => $u->name,
            'nia_pbsb' => $u->nia_pbsb,
            'angkatan' => $u->angkatan,
            'asal_instansi' => $u->{$instansiCol} ?? $u->universitas,
            'jurusan' => $u->jurusan ?? null,
            'region_kode' => null,
            'region_nama' => null,
            'sudah_memilih' => (bool) $u->sudah_memilih,
        ];
    }
}
