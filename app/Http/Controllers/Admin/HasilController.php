<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LaporanHasilService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HasilController extends Controller
{
    /**
     * Kunci sesi penanda laporan yang sudah dipratinjau admin.
     */
    public const SESI_PRATINJAU = 'hasil.versi_pratinjau';

    public function __construct(
        private readonly LaporanHasilService $laporanService,
    ) {}

    public function index(): View
    {
        return view('admin.hasil.index', [
            'laporan' => $this->laporanService->susun(),
        ]);
    }

    /**
     * Pratinjau laporan (HTML yang sama persis dengan isi PDF).
     */
    public function pratinjau(Request $request): Response
    {
        $laporan = $this->laporanService->susun(true);

        $request->session()->put(self::SESI_PRATINJAU, $laporan['versi']);

        return response(
            view('admin.hasil.laporan', ['laporan' => $laporan, 'mode' => 'pratinjau'])->render(),
            200,
            ['Cache-Control' => 'no-store, private']
        );
    }

    /**
     * Unduh PDF. Hanya diizinkan bila isi laporan saat ini sudah dipratinjau.
     */
    public function eksporPdf(Request $request): Response|RedirectResponse
    {
        $laporan = $this->laporanService->susun(true);

        if ($request->session()->get(self::SESI_PRATINJAU) !== $laporan['versi']) {
            return redirect()
                ->route('admin.hasil.index')
                ->with('error', 'Buka pratinjau laporan terlebih dahulu. Jika data suara berubah sejak pratinjau, pratinjau ulang sebelum mengekspor.');
        }

        $pdf = $this->laporanService->buatPdf(
            view('admin.hasil.laporan', ['laporan' => $laporan, 'mode' => 'pdf'])->render()
        );

        $namaBerkas = 'laporan-hasil-pemungutan-suara-'.Carbon::now('Asia/Jakarta')->format('Ymd-His').'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$namaBerkas.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
