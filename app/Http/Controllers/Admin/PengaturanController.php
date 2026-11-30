<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AturanPemilihanException;
use App\Http\Controllers\Controller;
use App\Services\PengaturanPemilihanService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function __construct(
        private readonly PengaturanPemilihanService $service,
    ) {}

    public function index(): View
    {
        return view('admin.pengaturan.index', [
            'p' => $this->service->ringkasan(),
        ]);
    }

    /**
     * Simpan informasi & jadwal pemilihan (hanya saat belum dimulai).
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pemilihan' => ['required', 'string', 'max:120'],
            'periode_pemilihan' => ['required', 'string', 'max:20'],
            'deskripsi_pemilihan' => ['required', 'string', 'max:300'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d'],
            'waktu_selesai' => ['required', 'date_format:H:i'],
        ]);

        try {
            $this->service->simpan($data, $this->namaAdmin($request));
        } catch (AturanPemilihanException $e) {
            return $this->kembaliDenganError($e);
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('status', 'Pengaturan pemilihan berhasil disimpan.');
    }

    /**
     * Mulai pemungutan suara sekarang.
     */
    public function mulai(Request $request): RedirectResponse
    {
        $request->validate([
            'konfirmasi_mulai' => ['accepted'],
        ], [
            'konfirmasi_mulai.accepted' => 'Centang konfirmasi untuk memulai pemungutan suara.',
        ]);

        try {
            $this->service->mulai($this->namaAdmin($request));
        } catch (AturanPemilihanException $e) {
            return $this->kembaliDenganError($e);
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('status', 'Pemungutan suara dimulai. Pengaturan inti kini terkunci.');
    }

    /**
     * Tutup pemungutan suara (permanen).
     */
    public function tutup(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'konfirmasi' => ['required', 'string'],
            'alasan' => ['nullable', 'string', 'max:300'],
        ], [
            'konfirmasi.required' => 'Ketik "'.PengaturanPemilihanService::KATA_KONFIRMASI_TUTUP.'" untuk mengonfirmasi penutupan.',
        ]);

        try {
            $this->service->tutup($this->namaAdmin($request), $input['konfirmasi'], $input['alasan'] ?? null);
        } catch (AturanPemilihanException $e) {
            return $this->kembaliDenganError($e);
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('status', 'Pemungutan suara ditutup. Hasil tetap berstatus sementara hingga diverifikasi.');
    }

    private function namaAdmin(Request $request): string
    {
        return $request->user()?->name ?? 'Administrator';
    }

    private function kembaliDenganError(AturanPemilihanException $e): RedirectResponse
    {
        return redirect()
            ->route('admin.pengaturan.index')
            ->with('error', $e->getMessage());
    }
}
