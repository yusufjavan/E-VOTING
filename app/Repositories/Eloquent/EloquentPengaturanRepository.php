<?php

namespace App\Repositories\Eloquent;

use App\Repositories\PengaturanRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EloquentPengaturanRepository implements PengaturanRepository
{
    public function semua(): array
    {
        $row = $this->firstRow();
        $extra = [];

        if ($row && isset($row->pengaturan)) {
            $decoded = is_string($row->pengaturan)
                ? json_decode($row->pengaturan, true)
                : (array) $row->pengaturan;
            if (is_array($decoded)) {
                $extra = $decoded;
            }
        }

        $defaults = $this->defaults();

        if ($row) {
            $defaults['nama_pemilihan'] = (string) ($row->nama ?? $defaults['nama_pemilihan']);
            $defaults['periode_pemilihan'] = (string) ($row->periode ?? $defaults['periode_pemilihan']);
            if (! empty($row->mulai)) {
                $defaults['waktu_mulai'] = (string) $row->mulai;
            }
            if (! empty($row->selesai)) {
                $defaults['waktu_selesai'] = (string) $row->selesai;
            }
        }

        return array_merge($defaults, $extra);
    }

    public function ambil(string $kunci, mixed $default = null): mixed
    {
        $semua = $this->semua();

        return $semua[$kunci] ?? $default;
    }

    public function perbaruiBanyak(array $data): array
    {
        $row = $this->firstRow();
        $current = $this->semua();
        $merged = array_merge($current, $data);

        $nama = (string) ($merged['nama_pemilihan'] ?? 'Pemilihan Umum CSSMoRA');
        $periode = (string) ($merged['periode_pemilihan'] ?? '2026–2027');

        $mulai = ! empty($merged['waktu_mulai'])
            ? Carbon::parse((string) $merged['waktu_mulai'])->format('Y-m-d H:i:s')
            : now()->format('Y-m-d H:i:s');
        $selesai = ! empty($merged['waktu_selesai'])
            ? Carbon::parse((string) $merged['waktu_selesai'])->format('Y-m-d H:i:s')
            : now()->addDays(2)->format('Y-m-d H:i:s');

        $payload = [
            'nama' => $nama,
            'periode' => $periode,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('pengaturan_pemilihan', 'pengaturan')) {
            $payload['pengaturan'] = json_encode($merged, JSON_UNESCAPED_UNICODE);
        }

        if ($row) {
            DB::table('pengaturan_pemilihan')->where('id', $row->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            DB::table('pengaturan_pemilihan')->insert($payload);
        }

        return $this->semua();
    }

    public function statusPemilihan(): string
    {
        $explicit = $this->ambil('status_pemilihan');
        if (in_array($explicit, ['belum_dimulai', 'berlangsung', 'selesai'], true)) {
            return $explicit;
        }

        $row = $this->firstRow();
        if ($row && ! empty($row->mulai) && ! empty($row->selesai)) {
            $now = Carbon::now('Asia/Jakarta');
            $mulai = Carbon::parse($row->mulai, 'Asia/Jakarta');
            $selesai = Carbon::parse($row->selesai, 'Asia/Jakarta');

            if ($now->lt($mulai)) {
                return 'belum_dimulai';
            }
            if ($now->gt($selesai)) {
                return 'selesai';
            }

            return 'berlangsung';
        }

        return 'belum_dimulai';
    }

    public function apakahPemilihanDibuka(): bool
    {
        return $this->statusPemilihan() === 'berlangsung';
    }

    private function firstRow(): ?object
    {
        if (! Schema::hasTable('pengaturan_pemilihan')) {
            return null;
        }

        return DB::table('pengaturan_pemilihan')->orderBy('id')->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'nama_pemilihan' => 'Pemilihan Ketua Umum CSSMoRA Periode 2026/2027',
            'nama_organisasi' => 'CSSMoRA',
            'periode_pemilihan' => '2026–2027',
            'deskripsi_pemilihan' => '',
            'deskripsi_hero' => 'Mari berpartisipasi dalam menentukan pemimpin terbaik untuk masa depan CSSMoRA yang lebih baik.',
            'teks_tombol' => 'Mulai Memilih',
            'judul_kandidat' => 'Daftar Kandidat',
            'deskripsi_kandidat' => 'Kenali visi dan misi para kandidat sebelum memberikan suara Anda.',
            'judul_pengumuman' => 'Pengumuman Terbaru',
            'judul_cta' => 'Suara Anda, Masa Depan CSSMoRA',
            'deskripsi_cta' => 'Bersama kita wujudkan organisasi yang lebih baik dan berdampak.',
            'footer_nama_situs' => 'CSSMoRA E-VOTING',
            'tagline_footer' => 'Loyalitas Tanpa Batas',
            'footer_hak_cipta' => 'Copyright © 2026 CSSMoRA Nasional, All rights reserved.',
            'tampilkan_banner' => true,
            'link_tentang' => '',
            'link_bantuan' => '',
            'link_kontak' => '',
            'link_youtube' => '',
            'link_instagram' => '',
            'email_kontak' => '',
            'tampilkan_hasil_sementara' => false,
            'catatan_panitia' => 'Gunakan hak pilih Anda secara jujur, langsung, bebas, dan rahasia.',
        ];
    }
}
