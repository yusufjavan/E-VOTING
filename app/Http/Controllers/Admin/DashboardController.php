<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PemilihRepository $pemilihRepository,
        private readonly KandidatRepository $kandidatRepository,
        private readonly PengaturanRepository $pengaturanRepository,
        private readonly PengumumanRepository $pengumumanRepository,
        private readonly HasilSuaraRepository $hasilSuaraRepository,
    ) {}

    public function __invoke(): View
    {
        $statistik = $this->pemilihRepository->statistikPartisipasi();
        $kandidatAktif = $this->kandidatRepository->aktif();
        $pengaturan = $this->pengaturanRepository->semua();
        $statusPemilihan = $this->pengaturanRepository->statusPemilihan();

        $pengumumanAktif = $this->pengumumanRepository->aktif();
        $pengumumanTerbaru = $pengumumanAktif[0] ?? ($this->pengumumanRepository->semua()[0] ?? null);

        $totalPemilih = (int) ($statistik['total_pemilih'] ?? 0);
        $sudahMemilih = (int) ($statistik['sudah_memilih'] ?? 0);
        $belumMemilih = (int) ($statistik['belum_memilih'] ?? 0);
        $persentasePartisipasi = (float) ($statistik['persentase'] ?? 0);
        $persentaseBelum = $totalPemilih > 0 ? round(100 - $persentasePartisipasi, 1) : 0.0;

        return view('admin.dashboard', [
            'statistik' => [
                'total_pemilih' => $totalPemilih,
                'sudah_memilih' => $sudahMemilih,
                'belum_memilih' => $belumMemilih,
                'persentase_sudah' => $persentasePartisipasi,
                'persentase_belum' => $persentaseBelum,
                'total_kandidat' => count($kandidatAktif),
                'total_suara_masuk' => $this->hasilSuaraRepository->totalSuaraMasuk(),
            ],
            'pengaturan' => $pengaturan,
            'statusPemilihan' => $statusPemilihan,
            'pengumumanTerbaru' => $pengumumanTerbaru,
            'tanggalHariIni' => Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y'),
            'diperbaruiPada' => Carbon::now('Asia/Jakarta')->format('H.i'),
        ]);
    }
}
