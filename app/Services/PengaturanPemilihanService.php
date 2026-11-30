<?php

namespace App\Services;

use App\Exceptions\AturanPemilihanException;
use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Aturan pelaksanaan pemilihan: jadwal, mulai, dan tutup pemungutan suara.
 *
 * Alur status satu arah: belum_dimulai → berlangsung → selesai.
 * Setelah selesai, pemungutan suara tidak dapat dibuka kembali.
 */
class PengaturanPemilihanService
{
    public const ZONA_WAKTU = 'Asia/Jakarta';

    /** Batas jadwal yang diperbolehkan. */
    public const DURASI_MINIMAL_MENIT = 60;

    public const DURASI_MAKSIMAL_HARI = 7;

    /** Syarat minimal data sebelum pemungutan suara boleh dimulai. */
    public const MINIMAL_KANDIDAT = 2;

    public const MINIMAL_PEMILIH = 1;

    /** Alasan penutupan dini minimal sekian karakter. */
    public const MINIMAL_ALASAN = 10;

    public const KATA_KONFIRMASI_TUTUP = 'TUTUP';

    private const MAKS_RIWAYAT = 50;

    public function __construct(
        private readonly PengaturanRepository $pengaturanRepository,
        private readonly KandidatRepository $kandidatRepository,
        private readonly PemilihRepository $pemilihRepository,
    ) {}

    /**
     * Data siap pakai untuk halaman Pengaturan Pemilihan.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(): array
    {
        $pengaturan = $this->pengaturanRepository->semua();
        $status = (string) $pengaturan['status_pemilihan'];
        $mulai = $this->parse($pengaturan['waktu_mulai']);
        $selesai = $this->parse($pengaturan['waktu_selesai']);
        $syarat = $this->syaratMulai($pengaturan);
        $syaratTerpenuhi = collect($syarat)->every(fn (array $s): bool => $s['terpenuhi']);

        return [
            'status' => $status,
            'labelStatus' => self::labelStatus($status),
            'langkah' => match ($status) {
                'belum_dimulai' => 1,
                'berlangsung' => 2,
                default => 3,
            },
            // Pengaturan inti hanya boleh diubah sebelum pemilihan dimulai.
            'terkunci' => $status !== 'belum_dimulai',
            'bisaMulai' => $status === 'belum_dimulai' && $syaratTerpenuhi,
            'bisaTutup' => $status === 'berlangsung',
            'tutupDini' => $status === 'berlangsung' && Carbon::now(self::ZONA_WAKTU)->lt($selesai),
            'syarat' => $syarat,
            'form' => [
                'nama_pemilihan' => (string) $pengaturan['nama_pemilihan'],
                'periode_pemilihan' => (string) $pengaturan['periode_pemilihan'],
                'deskripsi_pemilihan' => (string) $pengaturan['deskripsi_pemilihan'],
                'tanggal_mulai' => $mulai->format('Y-m-d'),
                'waktu_mulai' => $mulai->format('H:i'),
                'tanggal_selesai' => $selesai->format('Y-m-d'),
                'waktu_selesai' => $selesai->format('H:i'),
            ],
            'mulai' => $mulai,
            'selesai' => $selesai,
            'diperbaruiOleh' => $pengaturan['diperbarui_oleh'],
            'diperbaruiPada' => ! empty($pengaturan['diperbarui_pada'])
              ? $this->parse($pengaturan['diperbarui_pada'])
              : null,
            'riwayat' => array_slice(array_reverse((array) $pengaturan['riwayat_kontrol']), 0, 5),
            'batas' => [
                'durasiMinimalMenit' => self::DURASI_MINIMAL_MENIT,
                'durasiMaksimalHari' => self::DURASI_MAKSIMAL_HARI,
            ],
        ];
    }

    /**
     * Simpan informasi & jadwal pemilihan. Hanya boleh sebelum pemilihan dimulai.
     *
     * @param  array<string, string>  $data  Hasil validasi format dari controller.
     */
    public function simpan(array $data, string $oleh): void
    {
        $this->denganKunci(function () use ($data, $oleh): void {
            if ($this->pengaturanRepository->statusPemilihan() !== 'belum_dimulai') {
                throw new AturanPemilihanException(
                    'Pengaturan pemilihan terkunci karena pemungutan suara sudah dimulai.'
                );
            }

            $periode = $this->normalisasiPeriode((string) $data['periode_pemilihan']);

            $mulai = Carbon::createFromFormat('Y-m-d H:i', $data['tanggal_mulai'].' '.$data['waktu_mulai'], self::ZONA_WAKTU);
            $selesai = Carbon::createFromFormat('Y-m-d H:i', $data['tanggal_selesai'].' '.$data['waktu_selesai'], self::ZONA_WAKTU);

            $this->validasiJadwal($mulai, $selesai);

            $sekarang = Carbon::now(self::ZONA_WAKTU);

            $this->pengaturanRepository->perbaruiBanyak([
                'nama_pemilihan' => trim($data['nama_pemilihan']),
                'periode_pemilihan' => $periode,
                'deskripsi_pemilihan' => trim($data['deskripsi_pemilihan']),
                'waktu_mulai' => $mulai->format('Y-m-d H:i:s'),
                'waktu_selesai' => $selesai->format('Y-m-d H:i:s'),
                'diperbarui_oleh' => $oleh,
                'diperbarui_pada' => $sekarang->format('Y-m-d H:i:s'),
                'riwayat_kontrol' => $this->tambahRiwayat('simpan', $oleh, 'Pengaturan dan jadwal pemilihan diperbarui.'),
            ]);
        });
    }

    /**
     * Mulai pemungutan suara sekarang juga.
     */
    public function mulai(string $oleh): void
    {
        $this->denganKunci(function () use ($oleh): void {
            $pengaturan = $this->pengaturanRepository->semua();

            if ($pengaturan['status_pemilihan'] !== 'belum_dimulai') {
                throw new AturanPemilihanException(
                    $pengaturan['status_pemilihan'] === 'berlangsung'
                      ? 'Pemungutan suara sudah berlangsung.'
                      : 'Pemungutan suara sudah selesai dan tidak dapat dibuka kembali.'
                );
            }

            $belumTerpenuhi = collect($this->syaratMulai($pengaturan))
                ->reject(fn (array $s): bool => $s['terpenuhi'])
                ->pluck('label')
                ->all();

            if ($belumTerpenuhi !== []) {
                throw new AturanPemilihanException(
                    'Pemungutan suara belum dapat dimulai. Lengkapi: '.implode('; ', $belumTerpenuhi).'.'
                );
            }

            $sekarang = Carbon::now(self::ZONA_WAKTU)->startOfMinute();
            $selesai = $this->parse($pengaturan['waktu_selesai']);

            // Jadwal efektif dihitung dari saat dimulai; tenggat tetap sesuai pengaturan.
            $this->validasiRentang($sekarang, $selesai, fn (string $pesan) => throw new AturanPemilihanException($pesan));

            $this->pengaturanRepository->perbaruiBanyak([
                'status_pemilihan' => 'berlangsung',
                'waktu_mulai' => $sekarang->format('Y-m-d H:i:s'),
                'hasil_terverifikasi' => false,
                'diperbarui_oleh' => $oleh,
                'diperbarui_pada' => Carbon::now(self::ZONA_WAKTU)->format('Y-m-d H:i:s'),
                'riwayat_kontrol' => $this->tambahRiwayat('mulai', $oleh, 'Pemungutan suara dimulai.'),
            ]);
        });
    }

    /**
     * Tutup pemungutan suara. Permanen: tidak dapat dibuka kembali.
     *
     * @throws ValidationException bila konfirmasi / alasan tidak memenuhi syarat.
     */
    public function tutup(string $oleh, string $konfirmasi, ?string $alasan): void
    {
        $this->denganKunci(function () use ($oleh, $konfirmasi, $alasan): void {
            $pengaturan = $this->pengaturanRepository->semua();

            if ($pengaturan['status_pemilihan'] !== 'berlangsung') {
                throw new AturanPemilihanException(
                    $pengaturan['status_pemilihan'] === 'selesai'
                      ? 'Pemungutan suara sudah ditutup.'
                      : 'Pemungutan suara belum dimulai sehingga tidak dapat ditutup.'
                );
            }

            if (trim($konfirmasi) !== self::KATA_KONFIRMASI_TUTUP) {
                throw ValidationException::withMessages([
                    'konfirmasi' => 'Ketik "'.self::KATA_KONFIRMASI_TUTUP.'" untuk mengonfirmasi penutupan.',
                ]);
            }

            $sekarang = Carbon::now(self::ZONA_WAKTU);
            $dini = $sekarang->lt($this->parse($pengaturan['waktu_selesai']));
            $alasan = trim((string) $alasan);

            if ($dini && mb_strlen($alasan) < self::MINIMAL_ALASAN) {
                throw ValidationException::withMessages([
                    'alasan' => 'Penutupan sebelum waktu selesai wajib disertai alasan (minimal '.self::MINIMAL_ALASAN.' karakter).',
                ]);
            }

            $keterangan = $dini
              ? 'Pemungutan suara ditutup lebih awal. Alasan: '.$alasan
              : 'Pemungutan suara ditutup.';

            $ubah = [
                'status_pemilihan' => 'selesai',
                'hasil_terverifikasi' => false, // hasil tetap sementara hingga diverifikasi
                'diperbarui_oleh' => $oleh,
                'diperbarui_pada' => $sekarang->format('Y-m-d H:i:s'),
                'riwayat_kontrol' => $this->tambahRiwayat('tutup', $oleh, $keterangan),
            ];

            if ($dini) {
                $ubah['waktu_selesai'] = $sekarang->format('Y-m-d H:i:s');
            }

            $this->pengaturanRepository->perbaruiBanyak($ubah);
        });
    }

    /**
     * Daftar syarat yang harus terpenuhi sebelum pemungutan suara boleh dimulai.
     *
     * @param  array<string, mixed>|null  $pengaturan
     * @return array<int, array{label: string, terpenuhi: bool}>
     */
    public function syaratMulai(?array $pengaturan = null): array
    {
        $pengaturan ??= $this->pengaturanRepository->semua();

        $jumlahKandidat = count($this->kandidatRepository->aktif());
        $jumlahPemilih = (int) ($this->pemilihRepository->statistikPartisipasi()['total_pemilih'] ?? 0);

        $selesai = $this->parse($pengaturan['waktu_selesai']);
        $sisaMenit = Carbon::now(self::ZONA_WAKTU)->diffInMinutes($selesai, false);

        return [
            [
                'label' => 'Minimal '.self::MINIMAL_KANDIDAT.' kandidat dipublikasikan',
                'terpenuhi' => $jumlahKandidat >= self::MINIMAL_KANDIDAT,
            ],
            [
                'label' => 'Minimal '.self::MINIMAL_PEMILIH.' pemilih aktif terdaftar',
                'terpenuhi' => $jumlahPemilih >= self::MINIMAL_PEMILIH,
            ],
            [
                'label' => 'Nama, periode, dan deskripsi pemilihan terisi',
                'terpenuhi' => trim((string) $pengaturan['nama_pemilihan']) !== ''
                  && trim((string) $pengaturan['periode_pemilihan']) !== ''
                  && trim((string) $pengaturan['deskripsi_pemilihan']) !== '',
            ],
            [
                'label' => 'Waktu selesai masih ≥ '.self::DURASI_MINIMAL_MENIT.' menit dari sekarang',
                'terpenuhi' => $sisaMenit >= self::DURASI_MINIMAL_MENIT,
            ],
        ];
    }

    public static function labelStatus(string $status): string
    {
        return match ($status) {
            'belum_dimulai' => 'Belum Dimulai',
            'berlangsung' => 'Sedang Berlangsung',
            'selesai' => 'Selesai',
            default => ucfirst($status),
        };
    }

    /* ───────────── Validasi jadwal ───────────── */

    private function validasiJadwal(Carbon $mulai, Carbon $selesai): void
    {
        if ($mulai->lt(Carbon::now(self::ZONA_WAKTU)->startOfMinute())) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Waktu mulai tidak boleh di masa lalu.',
            ]);
        }

        $this->validasiRentang($mulai, $selesai, function (string $pesan): never {
            throw ValidationException::withMessages(['tanggal_selesai' => $pesan]);
        });
    }

    /**
     * @param  callable(string): never  $gagal
     */
    private function validasiRentang(Carbon $mulai, Carbon $selesai, callable $gagal): void
    {
        if ($selesai->lte($mulai)) {
            $gagal('Waktu selesai harus setelah waktu mulai.');
        }

        if ($mulai->diffInMinutes($selesai) < self::DURASI_MINIMAL_MENIT) {
            $gagal('Durasi pemungutan suara minimal '.self::DURASI_MINIMAL_MENIT.' menit.');
        }

        if ($mulai->diffInMinutes($selesai) > self::DURASI_MAKSIMAL_HARI * 24 * 60) {
            $gagal('Durasi pemungutan suara maksimal '.self::DURASI_MAKSIMAL_HARI.' hari.');
        }
    }

    /**
     * Periode berformat "2025-2026" (tahun kedua = tahun pertama + 1).
     */
    private function normalisasiPeriode(string $periode): string
    {
        if (! preg_match('/^\s*(\d{4})\s*[-–\/]\s*(\d{4})\s*$/u', $periode, $m) || (int) $m[2] !== (int) $m[1] + 1) {
            throw ValidationException::withMessages([
                'periode_pemilihan' => 'Periode harus berformat tahun berurutan, contoh: 2025–2026.',
            ]);
        }

        return $m[1].'–'.$m[2];
    }

    /* ───────────── Utilitas ───────────── */

    private function parse(mixed $nilai): Carbon
    {
        return Carbon::parse((string) $nilai, self::ZONA_WAKTU);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function tambahRiwayat(string $aksi, string $oleh, string $keterangan): array
    {
        $riwayat = (array) $this->pengaturanRepository->ambil('riwayat_kontrol', []);

        $riwayat[] = [
            'waktu' => Carbon::now(self::ZONA_WAKTU)->format('Y-m-d H:i:s'),
            'aksi' => $aksi,
            'oleh' => $oleh,
            'keterangan' => $keterangan,
        ];

        return array_slice($riwayat, -self::MAKS_RIWAYAT);
    }

    /**
     * Cegah dua admin mengubah status pada saat yang sama.
     */
    private function denganKunci(callable $aksi): void
    {
        $kunci = Cache::lock('kontrol_pemilihan', 10);

        if (! $kunci->get()) {
            throw new AturanPemilihanException('Perubahan lain sedang diproses. Coba lagi beberapa saat.');
        }

        try {
            $aksi();
        } finally {
            $kunci->release();
        }
    }
}
