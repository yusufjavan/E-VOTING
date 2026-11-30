<?php

namespace Database\Seeders;

use App\Models\PengaturanPemilihan;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PengaturanPemilihanSeeder extends Seeder
{
    public function run(): void
    {
        $mulai = Carbon::now('Asia/Jakarta')->subDay()->setTime(8, 0);
        $selesai = Carbon::now('Asia/Jakarta')->addDay()->setTime(17, 0);

        PengaturanPemilihan::create([
            'nama' => 'Pemilihan Ketua Umum CSSMoRA Periode 2026/2027',
            'periode' => '2026–2027',
            'mulai' => $mulai,
            'selesai' => $selesai,
            'pengaturan' => [
                'status_pemilihan' => 'berlangsung',
                'waktu_mulai' => $mulai->format('Y-m-d H:i:s'),
                'waktu_selesai' => $selesai->format('Y-m-d H:i:s'),
            ],
        ]);
    }
}
