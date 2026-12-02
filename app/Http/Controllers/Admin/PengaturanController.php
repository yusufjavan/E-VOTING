<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Repositories\KandidatRepository;
use App\Repositories\PengaturanRepository;
use App\Services\PengaturanPemilihanService as Aturan;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function __construct(
        private readonly PengaturanRepository $pengaturanRepo,
        private readonly KandidatRepository $kandidatRepo,
    ) {
    }

    public function index(): View
    {
        $raw = $this->pengaturanRepo->semua();
        $status = $this->pengaturanRepo->statusPemilihan();
        $terkunci = $status !== 'belum_dimulai';

        $langkah = match ($status) {
            'berlangsung' => 2,
            'selesai' => 3,
            default => 1,
        };

        $parseDateTime = function (?string $val, string $defaultDate, string $defaultTime): array {
            if (empty($val)) {
                return [$defaultDate, $defaultTime];
            }
            try {
                $dt = Carbon::parse($val, Aturan::ZONA_WAKTU);
                return [$dt->format('Y-m-d'), $dt->format('H:i')];
            } catch (\Throwable) {
                return [$defaultDate, $defaultTime];
            }
        };

        $today = Carbon::now(Aturan::ZONA_WAKTU)->format('Y-m-d');
        [$tglMulai, $wktMulai] = $parseDateTime($raw['waktu_mulai'] ?? null, $today, '08:00');
        [$tglSelesai, $wktSelesai] = $parseDateTime($raw['waktu_selesai'] ?? null, $today, '17:00');

        $kandidatAktif = count($this->kandidatRepo->aktif());
        $totalPemilih = User::query()->where('role', 'pemilih')->count();

        $syarat = [
            ['label' => 'Minimal 2 kandidat aktif tersedia', 'terpenuhi' => $kandidatAktif >= 2],
            ['label' => 'Minimal 1 pemilih terdaftar', 'terpenuhi' => $totalPemilih >= 1],
            ['label' => 'Nama pemilihan sudah diisi', 'terpenuhi' => ! empty($raw['nama_pemilihan'])],
        ];

        $syaratTerpenuhi = collect($syarat)->every(fn (array $s): bool => $s['terpenuhi']);

        $diperbaruiPada = null;
        if (! empty($raw['diperbarui_pada'])) {
            try {
                $diperbaruiPada = Carbon::parse((string) $raw['diperbarui_pada'], Aturan::ZONA_WAKTU);
            } catch (\Throwable) {
                $diperbaruiPada = null;
            }
        }

        $labelStatus = match ($status) {
            'berlangsung' => 'Sedang Berlangsung',
            'selesai' => 'Selesai',
            default => 'Belum Dimulai',
        };

        $selesaiCarbon = Carbon::parse("{$tglSelesai} {$wktSelesai}", Aturan::ZONA_WAKTU);
        $tutupDini = Carbon::now(Aturan::ZONA_WAKTU)->lt($selesaiCarbon);

        $p = [
            'status' => $status,
            'labelStatus' => $labelStatus,
            'selesai' => $selesaiCarbon,
            'tutupDini' => $tutupDini,
            'terkunci' => $terkunci,
            'langkah' => $langkah,
            'form' => [
                'nama_pemilihan' => (string) ($raw['nama_pemilihan'] ?? ''),
                'periode_pemilihan' => (string) ($raw['periode_pemilihan'] ?? ''),
                'deskripsi_pemilihan' => (string) ($raw['deskripsi_pemilihan'] ?? ''),
                'tanggal_mulai' => $tglMulai,
                'waktu_mulai' => $wktMulai,
                'tanggal_selesai' => $tglSelesai,
                'waktu_selesai' => $wktSelesai,
            ],
            'batas' => [
                'durasiMinimalMenit' => Aturan::DURASI_MINIMAL_MENIT,
                'durasiMaksimalHari' => Aturan::DURASI_MAKSIMAL_HARI,
            ],
            'bisaMulai' => $status === 'belum_dimulai' && $syaratTerpenuhi,
            'bisaTutup' => $status === 'berlangsung',
            'syarat' => $syarat,
            'diperbaruiPada' => $diperbaruiPada,
            'diperbaruiOleh' => (string) ($raw['diperbarui_oleh'] ?? 'Administrator'),
            'riwayat' => is_array($raw['riwayat_kontrol'] ?? null) ? $raw['riwayat_kontrol'] : [],
        ];

        return view('admin.pengaturan.index', compact('p'));
    }

    public function update(Request $request): RedirectResponse
    {
        if ($this->pengaturanRepo->statusPemilihan() !== 'belum_dimulai') {
            return back()->with('error', 'Pengaturan terkunci saat pemilihan berlangsung atau selesai.');
        }

        $validated = $request->validate([
            'nama_pemilihan' => ['required', 'string', 'max:120'],
            'periode_pemilihan' => ['nullable', 'string', 'max:20'],
            'deskripsi_pemilihan' => ['nullable', 'string', 'max:300'],
            'tanggal_mulai' => ['required', 'date'],
            'waktu_mulai' => ['required', 'string'],
            'tanggal_selesai' => ['required', 'date'],
            'waktu_selesai' => ['required', 'string'],
        ]);

        $mulai = Carbon::parse("{$validated['tanggal_mulai']} {$validated['waktu_mulai']}", Aturan::ZONA_WAKTU);
        $selesai = Carbon::parse("{$validated['tanggal_selesai']} {$validated['waktu_selesai']}", Aturan::ZONA_WAKTU);

        if ($selesai->lessThanOrEqualTo($mulai)) {
            return back()->withErrors(['tanggal_selesai' => 'Waktu selesai harus setelah waktu mulai.'])->withInput();
        }

        $this->pengaturanRepo->perbaruiBanyak([
            'nama_pemilihan' => $validated['nama_pemilihan'],
            'periode_pemilihan' => $validated['periode_pemilihan'] ?? '',
            'deskripsi_pemilihan' => $validated['deskripsi_pemilihan'] ?? '',
            'waktu_mulai' => $mulai->toIso8601String(),
            'waktu_selesai' => $selesai->toIso8601String(),
            'diperbarui_pada' => Carbon::now(Aturan::ZONA_WAKTU)->toIso8601String(),
            'diperbarui_oleh' => $request->user()?->name ?? 'Administrator',
        ]);

        return redirect()->route('admin.pengaturan.index')->with('status', 'Pengaturan pemilihan berhasil disimpan.');
    }

    public function mulai(Request $request): RedirectResponse
    {
        if ($this->pengaturanRepo->statusPemilihan() !== 'belum_dimulai') {
            return back()->with('error', 'Pemilihan tidak dalam status belum dimulai.');
        }

        $riwayat = $this->pengaturanRepo->ambil('riwayat_kontrol', []);
        $riwayat[] = [
            'keterangan' => 'Pemungutan suara dimulai',
            'oleh' => $request->user()?->name ?? 'Administrator',
            'waktu' => Carbon::now(Aturan::ZONA_WAKTU)->toIso8601String(),
        ];

        $this->pengaturanRepo->perbaruiBanyak([
            'status_pemilihan' => 'berlangsung',
            'riwayat_kontrol' => $riwayat,
            'diperbarui_pada' => Carbon::now(Aturan::ZONA_WAKTU)->toIso8601String(),
            'diperbarui_oleh' => $request->user()?->name ?? 'Administrator',
        ]);

        return redirect()->route('admin.pengaturan.index')->with('status', 'Pemungutan suara berhasil dimulai.');
    }

    public function tutup(Request $request): RedirectResponse
    {
        if ($this->pengaturanRepo->statusPemilihan() !== 'berlangsung') {
            return back()->with('error', 'Pemilihan tidak sedang berlangsung.');
        }

        $validated = $request->validate([
            'konfirmasi' => ['required', 'string'],
            'alasan' => ['nullable', 'string', 'max:200'],
        ]);

        if (trim($validated['konfirmasi']) !== Aturan::KATA_KONFIRMASI_TUTUP) {
            return back()->withErrors(['konfirmasi' => 'Kata konfirmasi tidak sesuai.'])->withInput();
        }

        $riwayat = $this->pengaturanRepo->ambil('riwayat_kontrol', []);
        $riwayat[] = [
            'keterangan' => 'Pemungutan suara ditutup' . (! empty($validated['alasan']) ? " ({$validated['alasan']})" : ''),
            'oleh' => $request->user()?->name ?? 'Administrator',
            'waktu' => Carbon::now(Aturan::ZONA_WAKTU)->toIso8601String(),
        ];

        $this->pengaturanRepo->perbaruiBanyak([
            'status_pemilihan' => 'selesai',
            'riwayat_kontrol' => $riwayat,
            'diperbarui_pada' => Carbon::now(Aturan::ZONA_WAKTU)->toIso8601String(),
            'diperbarui_oleh' => $request->user()?->name ?? 'Administrator',
        ]);

        return redirect()->route('admin.pengaturan.index')->with('status', 'Pemungutan suara berhasil ditutup.');
    }

    public function reset(Request $request): RedirectResponse
    {
        if ($this->pengaturanRepo->statusPemilihan() === 'belum_dimulai') {
            return back()->with('status', 'Status pemilihan sudah Belum Dimulai.');
        }

        $riwayat = $this->pengaturanRepo->ambil('riwayat_kontrol', []);
        $riwayat[] = [
            'keterangan' => 'Status pemilihan direset ke Belum Dimulai',
            'oleh' => $request->user()?->name ?? 'Administrator',
            'waktu' => Carbon::now(Aturan::ZONA_WAKTU)->toIso8601String(),
        ];

        $sekarang = Carbon::now(Aturan::ZONA_WAKTU);
        $payload = [
            'status_pemilihan' => 'belum_dimulai',
            'riwayat_kontrol' => $riwayat,
            'diperbarui_pada' => $sekarang->toIso8601String(),
            'diperbarui_oleh' => $request->user()?->name ?? 'Administrator',
        ];

        $waktuSelesai = $this->pengaturanRepo->ambil('waktu_selesai');
        if (empty($waktuSelesai) || Carbon::parse((string) $waktuSelesai, Aturan::ZONA_WAKTU)->lessThanOrEqualTo($sekarang)) {
            $mulaiBaru = $sekarang->copy()->addDays(2)->setTime(8, 0, 0);
            $selesaiBaru = $sekarang->copy()->addDays(4)->setTime(17, 0, 0);
            $payload['waktu_mulai'] = $mulaiBaru->toIso8601String();
            $payload['waktu_selesai'] = $selesaiBaru->toIso8601String();
        }

        $this->pengaturanRepo->perbaruiBanyak($payload);

        return redirect()->route('admin.pengaturan.index')->with('status', 'Status pemilihan berhasil direset ke Belum Dimulai.');
    }
}
