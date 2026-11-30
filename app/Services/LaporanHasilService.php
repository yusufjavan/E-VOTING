<?php

namespace App\Services;

use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun data laporan perolehan suara dan merender PDF-nya.
 *
 * Laporan hanya memuat angka agregat per kandidat. Tidak ada data yang
 * menghubungkan identitas pemilih dengan pilihannya.
 */
class LaporanHasilService
{
    private const WARNA = ['#0B4CE0', '#A3E635', '#0E7490', '#7C3AED', '#EA580C', '#BE185D'];

    private const ZONA_WAKTU = 'Asia/Jakarta';

    public function __construct(
        private readonly HasilSuaraRepository $hasilSuaraRepository,
        private readonly KandidatRepository $kandidatRepository,
        private readonly PemilihRepository $pemilihRepository,
        private readonly PengaturanRepository $pengaturanRepository,
    ) {}

    /**
     * @param  bool  $sertakanFoto  true untuk laporan (foto disematkan sebagai data URI)
     * @return array<string, mixed>
     */
    public function susun(bool $sertakanFoto = false): array
    {
        $status = $this->pengaturanRepository->statusPemilihan();
        $pengaturan = $this->pengaturanRepository->semua();
        $partisipasi = $this->pemilihRepository->statistikPartisipasi();
        $totalSuara = $this->hasilSuaraRepository->totalSuaraMasuk();

        // Kandidat yang dipublikasikan, ditambah kandidat berstatus draft yang sudah punya suara.
        $kandidat = array_values(array_filter(
            $this->kandidatRepository->semua(),
            fn (array $k): bool => (bool) ($k['aktif'] ?? false)
              || $this->hasilSuaraRepository->suaraUntukKandidat($k['id']) > 0
        ));

        $ringkasan = $this->hasilSuaraRepository->ringkasanHasil($kandidat);

        $baris = [];
        foreach ($ringkasan as $i => $hasil) {
            $k = $kandidat[$i];

            $baris[] = [
                'id' => $k['id'],
                'nomor_urut' => (int) ($k['nomor_urut'] ?? 0),
                'nomor_label' => str_pad((string) ($k['nomor_urut'] ?? 0), 2, '0', STR_PAD_LEFT),
                'nama' => (string) $k['nama'],
                'jumlah_suara' => (int) $hasil['jumlah_suara'],
                'persentase' => (float) $hasil['persentase'],
                'foto_url' => $k['foto_url'] ?? null,
                'foto_data' => $sertakanFoto ? $this->fotoDataUri($k['foto_path'] ?? null) : null,
                'warna' => self::WARNA[$i % count(self::WARNA)],
            ];
        }

        $peringkat = $this->susunPeringkat($baris);

        $stat = [
            'pemilih_berhak' => (int) ($partisipasi['total_pemilih'] ?? 0),
            'suara_masuk' => $totalSuara,
            'partisipasi' => (float) ($partisipasi['persentase'] ?? 0),
            'belum_memilih' => (int) ($partisipasi['belum_memilih'] ?? 0),
        ];

        return [
            'nama_pemilihan' => (string) ($pengaturan['nama_pemilihan'] ?? 'Pemilihan CSSMoRA'),
            'periode' => (string) ($pengaturan['periode_pemilihan'] ?? ''),
            'status' => $status,
            'status_label' => $this->labelStatus($status),
            'status_catatan' => $this->catatanStatus($status),
            'dibuat_pada' => Carbon::now(self::ZONA_WAKTU)->locale('id')->translatedFormat('d F Y, H.i').' WIB',
            'statistik' => $stat,
            'kandidat' => $baris,
            'peringkat' => $peringkat,
            'total_suara_valid' => array_sum(array_column($baris, 'jumlah_suara')),
            // Penanda isi laporan: berubah bila status, suara, atau partisipasi berubah.
            'versi' => md5((string) json_encode([
                $status,
                $totalSuara,
                array_map(fn (array $b): array => [$b['id'], $b['jumlah_suara']], $baris),
                $partisipasi,
            ])),
        ];
    }

    public function buatPdf(string $html): string
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('tempDir', sys_get_temp_dir());

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Urutkan dari suara terbanyak; suara sama berbagi peringkat yang sama.
     *
     * @param  array<int, array<string, mixed>>  $baris
     * @return array<int, array<string, mixed>>
     */
    private function susunPeringkat(array $baris): array
    {
        usort(
            $baris,
            fn (array $a, array $b): int => [$b['jumlah_suara'], $a['nomor_urut']] <=> [$a['jumlah_suara'], $b['nomor_urut']]
        );

        $peringkat = 0;
        $suaraSebelumnya = null;

        foreach ($baris as $i => $item) {
            if ($item['jumlah_suara'] !== $suaraSebelumnya) {
                $peringkat = $i + 1;
                $suaraSebelumnya = $item['jumlah_suara'];
            }

            $baris[$i]['peringkat'] = $peringkat;
        }

        return $baris;
    }

    private function labelStatus(string $status): string
    {
        return match ($status) {
            'berlangsung' => 'Hasil sementara (pemungutan suara masih berlangsung)',
            'selesai' => 'Pemungutan suara selesai (menunggu verifikasi)',
            default => 'Pemungutan suara belum dimulai',
        };
    }

    private function catatanStatus(string $status): string
    {
        return match ($status) {
            'berlangsung' => 'Angka dapat berubah selama pemungutan suara masih berlangsung.',
            'selesai' => 'Hasil tetap berstatus sementara hingga diverifikasi panitia.',
            default => 'Belum ada pemungutan suara yang resmi berjalan; angka yang tampil bukan hasil pemilihan.',
        };
    }

    private function fotoDataUri(?string $path): ?string
    {
        if ($path === null || $path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $isi = Storage::disk('public')->get($path);
        $ekstensi = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($ekstensi === 'webp') {
            // Dompdf tidak membaca WebP; ubah ke PNG bila GD mendukung.
            if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
                return null;
            }

            $gambar = @imagecreatefromstring($isi);
            if ($gambar === false) {
                return null;
            }

            ob_start();
            imagepng($gambar);
            $png = (string) ob_get_clean();

            return 'data:image/png;base64,'.base64_encode($png);
        }

        $mime = match ($ekstensi) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => null,
        };

        return $mime === null ? null : 'data:'.$mime.';base64,'.base64_encode($isi);
    }
}
