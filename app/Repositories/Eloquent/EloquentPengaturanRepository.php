<?php

namespace App\Repositories\Eloquent;

use App\Models\PengaturanPemilihan;
use App\Repositories\PengaturanRepository;
use Carbon\Carbon;

class EloquentPengaturanRepository implements PengaturanRepository
{
    public function semua(): array
    {
        $record = $this->record();
        $stored = is_array($record->pengaturan) ? $record->pengaturan : [];

        $semua = array_merge($this->defaultData(), $stored, [
            'nama_pemilihan' => (string) ($record->nama ?: ($stored['nama_pemilihan'] ?? $this->defaultData()['nama_pemilihan'])),
            'periode_pemilihan' => (string) ($record->periode ?: ($stored['periode_pemilihan'] ?? $this->defaultData()['periode_pemilihan'])),
            'waktu_mulai' => $record->mulai?->format('Y-m-d H:i:s') ?? ($stored['waktu_mulai'] ?? $this->defaultData()['waktu_mulai']),
            'waktu_selesai' => $record->selesai?->format('Y-m-d H:i:s') ?? ($stored['waktu_selesai'] ?? $this->defaultData()['waktu_selesai']),
        ]);

        $semua['status_pemilihan'] = $this->hitungStatusEfektif($semua);

        return $semua;
    }

    public function ambil(string $kunci, mixed $default = null): mixed
    {
        return $this->semua()[$kunci] ?? $default;
    }

    public function perbaruiBanyak(array $data): array
    {
        $record = $this->record();
        $terkini = array_merge($this->semua(), $data);

        $mulai = ! empty($terkini['waktu_mulai'])
            ? Carbon::parse((string) $terkini['waktu_mulai'], 'Asia/Jakarta')
            : $record->mulai;
        $selesai = ! empty($terkini['waktu_selesai'])
            ? Carbon::parse((string) $terkini['waktu_selesai'], 'Asia/Jakarta')
            : $record->selesai;

        $record->update([
            'nama' => (string) ($terkini['nama_pemilihan'] ?? $record->nama),
            'periode' => (string) ($terkini['periode_pemilihan'] ?? $record->periode),
            'mulai' => $mulai,
            'selesai' => $selesai,
            'pengaturan' => $terkini,
        ]);

        return $this->semua();
    }

    public function statusPemilihan(): string
    {
        return (string) ($this->semua()['status_pemilihan'] ?? 'belum_dimulai');
    }

    public function apakahPemilihanDibuka(): bool
    {
        return $this->statusPemilihan() === 'berlangsung';
    }

    private function record(): PengaturanPemilihan
    {
        $record = PengaturanPemilihan::query()->first();

        if ($record) {
            return $record;
        }

        $defaults = $this->defaultData();

        return PengaturanPemilihan::create([
            'nama' => $defaults['nama_pemilihan'],
            'periode' => $defaults['periode_pemilihan'],
            'mulai' => Carbon::parse($defaults['waktu_mulai'], 'Asia/Jakarta'),
            'selesai' => Carbon::parse($defaults['waktu_selesai'], 'Asia/Jakarta'),
            'pengaturan' => $defaults,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hitungStatusEfektif(array $data): string
    {
        $status = (string) ($data['status_pemilihan'] ?? 'belum_dimulai');

        if ($status === 'berlangsung' && ! empty($data['waktu_selesai'])) {
            $selesai = Carbon::parse((string) $data['waktu_selesai'], 'Asia/Jakarta');

            if (Carbon::now('Asia/Jakarta')->gt($selesai)) {
                return 'selesai';
            }
        }

        return $status;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultData(): array
    {
        return [
            'nama_pemilihan' => 'Pemilihan Ketua Umum CSSMoRA Periode 2026/2027',
            'nama_organisasi' => 'CSSMoRA',
            'deskripsi_hero' => 'Mari berpartisipasi dalam menentukan pemimpin terbaik untuk masa depan CSSMoRA yang lebih baik.',
            'teks_tombol' => 'Mulai Memilih',
            'judul_kandidat' => 'Daftar Kandidat',
            'deskripsi_kandidat' => 'Kenali visi dan misi para kandidat sebelum memberikan suara Anda.',
            'judul_pengumuman' => 'Pengumuman Terbaru',
            'judul_cta' => 'Suara Anda, Masa Depan CSSMoRA',
            'deskripsi_cta' => 'Bersama kita wujudkan organisasi yang lebih baik dan berdampak.',
            'tagline_footer' => 'Loyalitas Tanpa Batas',
            'footer_nama_situs' => 'CSSMoRA E-VOTING',
            'footer_hak_cipta' => 'Copyright © 2026 CSSMoRA Nasional, All rights reserved.',
            'footer_tautan_nama_1' => 'Tentang CSSMoRA',
            'footer_tautan_nama_2' => 'Bantuan',
            'footer_tautan_nama_3' => 'Kontak',
            'tampilkan_banner' => true,
            'link_tentang' => '',
            'link_bantuan' => '',
            'link_kontak' => '',
            'link_youtube' => '',
            'link_instagram' => '',
            'email_kontak' => '',
            'periode_pemilihan' => '2026–2027',
            'deskripsi_pemilihan' => 'Pemilihan kepengurusan CSSMoRA secara langsung, bebas, dan rahasia.',
            'status_pemilihan' => 'berlangsung',
            'waktu_mulai' => Carbon::now('Asia/Jakarta')->subDay()->setTime(8, 0)->format('Y-m-d H:i:s'),
            'waktu_selesai' => Carbon::now('Asia/Jakarta')->addDay()->setTime(17, 0)->format('Y-m-d H:i:s'),
            'hasil_terverifikasi' => false,
            'diperbarui_oleh' => null,
            'diperbarui_pada' => null,
            'riwayat_kontrol' => [],
            'tampilkan_hasil_sementara' => false,
            'catatan_panitia' => 'Gunakan hak pilih Anda secara jujur, langsung, bebas, dan rahasia.',
        ];
    }
}
