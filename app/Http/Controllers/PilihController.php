<?php

namespace App\Http\Controllers;

use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class PilihController extends Controller
{
    public function __construct(
        private readonly KandidatRepository $kandidatRepo,
        private readonly PengaturanRepository $pengaturanRepo,
        private readonly PemilihRepository $pemilihRepo,
        private readonly HasilSuaraRepository $hasilSuaraRepo,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user || ! $user->isPemilih()) {
            abort(403, 'Halaman pemungutan suara khusus untuk pemilih.');
        }

        $hasVoted = (bool) $user->sudah_memilih;
        $candidates = $this->kandidatRepo->aktif();
        $election = $this->pengaturanRepo->semua();
        $election['status_pemilihan'] = $this->pengaturanRepo->statusPemilihan();

        return view('pilih.index', compact('candidates', 'election', 'hasVoted'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (! $user || ! $user->isPemilih()) {
            abort(403, 'Hanya pemilih yang dapat memberikan suara.');
        }

        if (! $this->pengaturanRepo->apakahPemilihanDibuka()) {
            $pesan = $this->pengaturanRepo->statusPemilihan() === 'selesai'
                ? 'Pemilihan sudah selesai.'
                : 'Pemilihan belum dimulai.';

            return back()->withErrors(['vote' => $pesan]);
        }

        if ($this->pemilihRepo->sudahMemilih($user->id)) {
            return back()->withErrors(['vote' => 'Anda sudah memilih sebelumnya.']);
        }

        $validated = $request->validate([
            'candidate_id' => ['required', 'integer'],
        ]);
        $candidateId = (int) $validated['candidate_id'];

        $candidate = collect($this->kandidatRepo->aktif())->firstWhere('id', $candidateId);
        if (! $candidate) {
            return back()->withErrors(['vote' => 'Kandidat yang dipilih tidak valid.']);
        }

        $recorded = DB::transaction(function () use ($user, $candidateId): bool {
            if (! $this->pemilihRepo->tandaiSudahMemilih($user->id)) {
                return false;
            }

            $this->hasilSuaraRepo->tambahSuara($candidateId);

            return true;
        });

        if (! $recorded) {
            return back()->withErrors(['vote' => 'Anda sudah memilih sebelumnya.']);
        }

        Session::flash('pilihan', $candidate);

        return redirect()->route('pilih.index')->with('status', 'suara_terkirim');
    }
}
