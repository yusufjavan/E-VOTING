<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use App\Services\PemungutanSuaraService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use RuntimeException;

class PilihController extends Controller
{
    public const PEMILIH_DEMO_ID = 1;
    protected $kandidatRepo;
    protected $pengaturanRepo;

    public function __construct(
        KandidatRepository $kandidatRepo,
        PengaturanRepository $pengaturanRepo,
        private readonly PemilihRepository $pemilihRepo,
        private readonly PemungutanSuaraService $pemungutanSuaraService,
    ) {
        $this->kandidatRepo   = $kandidatRepo;
        $this->pengaturanRepo = $pengaturanRepo;
    }

    /**
     * Tampilkan halaman pilih kandidat.
     */
    public function index(Request $request)
    {
        $voterId  = $this->resolveVoterId($request);
        $hasVoted = $voterId !== null ? $this->pemilihRepo->sudahMemilih($voterId) : false;

        $candidates = $this->kandidatRepo->aktif();
        $election   = $this->pengaturanRepo->semua();
        $isAdmin    = (bool) $request->user()?->isAdmin();

        return view('pilih.index', compact('candidates', 'election', 'hasVoted', 'isAdmin'));
    }

    /**
     * Proses pengiriman suara melalui PemungutanSuaraService.
     */
    public function store(Request $request)
    {
        // Akun admin hanya memantau tampilan pemilih; tidak boleh memberikan suara.
        if ($request->user()?->isAdmin()) {
            return back()->withErrors(['vote' => 'Akun admin tidak dapat memberikan suara. Halaman ini hanya untuk pratinjau.']);
        }

        $voterId = $this->resolveVoterId($request);
        if ($voterId === null) {
            return back()->withErrors(['vote' => 'Data pemilih aktif tidak ditemukan.']);
        }

        $validated = $request->validate([
            'candidate_id' => 'required|integer',
        ]);
        $candidateId = (int) $validated['candidate_id'];

        $candidates = $this->kandidatRepo->aktif();
        $candidate  = collect($candidates)->firstWhere('id', $candidateId);
        if (! $candidate) {
            return back()->withErrors(['vote' => 'Kandidat yang dipilih tidak valid.']);
        }

        try {
            $this->pemungutanSuaraService->kirimSuara($voterId, $candidateId);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['vote' => $exception->getMessage()]);
        }

        // Simpan kandidat terpilih di flash session untuk modal satu kali pakai.
        Session::flash('pilihan', $candidate);

        return redirect()->route('pilih.index')->with('status', 'suara_terkirim');
    }

    private function resolveVoterId(Request $request): int|string|null
    {
        if ($request->user()?->isPemilih()) {
            return $request->user()->id;
        }

        $demoPemilih = User::query()
            ->where('role', 'pemilih')
            ->where('status_aktif', true)
            ->orderBy('id')
            ->value('id');

        return $demoPemilih ?? self::PEMILIH_DEMO_ID;
    }
}
