<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PengaturanRepository $pengaturanRepo,
        private readonly KandidatRepository $kandidatRepo,
        private readonly HasilSuaraRepository $hasilSuaraRepo,
        private readonly PengumumanRepository $pengumumanRepo,
    ) {
    }

    public function __invoke(): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $pengaturan = $this->pengaturanRepo->semua();
        $statusPemilihan = $this->pengaturanRepo->statusPemilihan();

        $totalPemilih = User::query()->where('role', 'pemilih')->count();
        $sudahMemilih = User::query()->where('role', 'pemilih')->where('sudah_memilih', true)->count();
        $belumMemilih = max(0, $totalPemilih - $sudahMemilih);

        $persentaseSudah = $totalPemilih > 0 ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0.0;
        $persentaseBelum = $totalPemilih > 0 ? round(100 - $persentaseSudah, 1) : 0.0;

        $kandidat = $this->kandidatRepo->semua();
        $totalSuaraMasuk = $this->hasilSuaraRepo->totalSuaraMasuk();

        $statistik = [
            'total_pemilih' => $totalPemilih,
            'sudah_memilih' => $sudahMemilih,
            'belum_memilih' => $belumMemilih,
            'persentase_sudah' => $persentaseSudah,
            'persentase_belum' => $persentaseBelum,
            'total_kandidat' => count($kandidat),
            'total_suara_masuk' => $totalSuaraMasuk,
        ];

        $mulai = ! empty($pengaturan['waktu_mulai'])
            ? Carbon::parse((string) $pengaturan['waktu_mulai'], 'Asia/Jakarta')
            : $now->copy()->startOfDay()->addHours(8);
        $selesai = ! empty($pengaturan['waktu_selesai'])
            ? Carbon::parse((string) $pengaturan['waktu_selesai'], 'Asia/Jakarta')
            : $mulai->copy()->addHours(12);

        if ($selesai->lessThanOrEqualTo($mulai)) {
            $selesai = $mulai->copy()->addHours(12);
        }

        $totalSeconds = max(60, $mulai->diffInSeconds($selesai));
        $bucketCount = 7;
        $stepSeconds = $totalSeconds / ($bucketCount - 1);
        $hasWaktuMemilih = Schema::hasColumn('users', 'waktu_memilih');

        $aktivitasSuara = [];
        for ($i = 0; $i < $bucketCount; $i++) {
            $pointTime = $mulai->copy()->addSeconds((int) round($i * $stepSeconds));
            $bucketStart = $i === 0
                ? $mulai->copy()
                : $mulai->copy()->addSeconds((int) round(($i - 0.5) * $stepSeconds));
            $bucketEnd = $i === $bucketCount - 1
                ? $selesai->copy()
                : $mulai->copy()->addSeconds((int) round(($i + 0.5) * $stepSeconds));

            $jumlah = 0;
            if ($hasWaktuMemilih) {
                $jumlah = User::query()
                    ->where('role', 'pemilih')
                    ->where('sudah_memilih', true)
                    ->whereNotNull('waktu_memilih')
                    ->whereBetween('waktu_memilih', [$bucketStart, $bucketEnd])
                    ->count();
            }

            $aktivitasSuara[] = [
                'label' => $pointTime->copy()->locale('id')->translatedFormat('d M, H.i'),
                'jumlah' => $jumlah,
            ];
        }

        $pengumumanAktif = $this->pengumumanRepo->aktif();
        $pengumumanTerbaru = $pengumumanAktif[0] ?? null;

        return view('admin.dashboard', [
            'statusPemilihan' => $statusPemilihan,
            'pengaturan' => $pengaturan,
            'statistik' => $statistik,
            'aktivitasSuara' => $aktivitasSuara,
            'pengumumanTerbaru' => $pengumumanTerbaru,
            'tanggalHariIni' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
            'diperbaruiPada' => $now->format('H.i'),
        ]);
    }
}
