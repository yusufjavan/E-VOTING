<?php

namespace App\Http\Controllers;

use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    public function __construct(
        private readonly PengaturanRepository $pengaturanRepository,
        private readonly KandidatRepository $kandidatRepository,
        private readonly PemilihRepository $pemilihRepository,
        private readonly PengumumanRepository $pengumumanRepository,
    ) {}

    public function __invoke(Request $request): View
    {
        $sudahMemilih = $request->user()?->isPemilih()
            ? $this->pemilihRepository->sudahMemilih($request->user()->id)
            : false;

        return view('welcome', [
            'pengaturan' => $this->pengaturanRepository->semua(),
            'statusPemilihan' => $this->pengaturanRepository->statusPemilihan(),
            'sudahMemilih' => $sudahMemilih,
            'kandidatAktif' => $this->kandidatRepository->aktif(),
            'pengumumanAktif' => $this->pengumumanRepository->aktif(),
        ]);
    }
}
