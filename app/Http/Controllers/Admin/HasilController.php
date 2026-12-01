<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PengaturanRepository;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class HasilController extends Controller
{
    public function __construct(
        private readonly KandidatRepository $kandidatRepo,
        private readonly HasilSuaraRepository $hasilSuaraRepo,
        private readonly PengaturanRepository $pengaturanRepo,
    ) {
    }

    public function index(): View
    {
        $laporan = $this->buildLaporan();

        return view('admin.hasil.index', compact('laporan'));
    }

    public function pratinjau(): View
    {
        $laporan = $this->buildLaporan();

        return view('admin.hasil.laporan', [
            'laporan' => $laporan,
            'mode' => 'pratinjau',
        ]);
    }

    public function eksporPdf(): Response|View
    {
        $laporan = $this->buildLaporan();

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.hasil.laporan', [
                'laporan' => $laporan,
                'mode' => 'pdf',
            ]);

            return $pdf->download('laporan-hasil-pemungutan-suara.pdf');
        }

        return response()
            ->view('admin.hasil.pdf', compact('laporan'))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildLaporan(): array
    {
        $pengaturan = $this->pengaturanRepo->semua();
        $status = $this->pengaturanRepo->statusPemilihan();

        $statusLabel = match ($status) {
            'berlangsung' => 'Pemungutan Suara Berlangsung',
            'selesai' => 'Pemungutan Suara Selesai',
            default => 'Pemungutan Suara Belum Dimulai',
        };

        $pemilihBerhak = User::query()->where('role', 'pemilih')->count();
        $sudahMemilih = User::query()->where('role', 'pemilih')->where('sudah_memilih', true)->count();
        $belumMemilih = max(0, $pemilihBerhak - $sudahMemilih);

        $kandidatList = $this->kandidatRepo->semua();
        $ringkasan = $this->hasilSuaraRepo->ringkasanHasil($kandidatList);
        $totalSuaraValid = $this->hasilSuaraRepo->totalSuaraMasuk();
        $suaraMasuk = max($sudahMemilih, $totalSuaraValid);
        $partisipasi = $pemilihBerhak > 0 ? round(($suaraMasuk / $pemilihBerhak) * 100, 1) : 0.0;

        $palette = ['#0B4CE0', '#84CC16', '#0EA5E9', '#F59E0B', '#6366F1'];
        $kandidat = collect($ringkasan)->values()->map(function (array $row, int $i) use ($totalSuaraValid, $palette): array {
            $suara = (int) ($row['jumlah_suara'] ?? 0);
            $persen = $totalSuaraValid > 0 ? round(($suara / $totalSuaraValid) * 100, 1) : 0.0;

            return [
                'id' => $row['id'] ?? $row['kandidat_id'] ?? ($i + 1),
                'nomor_urut' => (int) ($row['nomor_urut'] ?? ($i + 1)),
                'nomor_label' => str_pad((string) ($row['nomor_urut'] ?? ($i + 1)), 2, '0', STR_PAD_LEFT),
                'nama' => $row['nama'] ?? '-',
                'jumlah_suara' => $suara,
                'persentase' => $persen,
                'warna' => $palette[$i % count($palette)],
            ];
        })->all();

        $peringkat = collect($kandidat)
            ->sortByDesc('jumlah_suara')
            ->values()
            ->map(function (array $item, int $idx): array {
                $item['peringkat'] = $idx + 1;
                return $item;
            })
            ->all();

        return [
            'nama_pemilihan' => (string) ($pengaturan['nama_pemilihan'] ?? 'Pemilihan Umum CSSMoRA'),
            'periode' => (string) ($pengaturan['periode_pemilihan'] ?? ''),
            'status' => $status,
            'status_label' => $statusLabel,
            'status_catatan' => $status === 'selesai'
                ? 'Hasil final berdasarkan seluruh suara sah yang tercatat.'
                : 'Hasil bersifat sementara selama pemungutan suara belum ditutup.',
            'dibuat_pada' => Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') . ' WIB',
            'total_suara_valid' => $totalSuaraValid,
            'statistik' => [
                'pemilih_berhak' => $pemilihBerhak,
                'suara_masuk' => $suaraMasuk,
                'belum_memilih' => $belumMemilih,
                'partisipasi' => $partisipasi,
            ],
            'kandidat' => $kandidat,
            'peringkat' => $peringkat,
        ];
    }
}
