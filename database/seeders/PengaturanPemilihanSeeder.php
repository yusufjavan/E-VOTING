<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PengaturanPemilihanSeeder extends Seeder
{
    public function run(): void
    {
        $mulai = now('Asia/Jakarta')->addDays(2)->setTime(8, 0, 0);
        $selesai = now('Asia/Jakarta')->addDays(4)->setTime(17, 0, 0);
        $now = now();

        $payload = [
            'nama' => 'Pemilihan Ketua CSSMoRA',
            'periode' => '2026 – 2027',
            'mulai' => $mulai->format('Y-m-d H:i:s'),
            'selesai' => $selesai->format('Y-m-d H:i:s'),
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (Schema::hasColumn('pengaturan_pemilihan', 'pengaturan')) {
            $payload['pengaturan'] = json_encode([
                'status_pemilihan' => 'belum_dimulai',
                'waktu_mulai' => $mulai->format('Y-m-d H:i:s'),
                'waktu_selesai' => $selesai->format('Y-m-d H:i:s'),
            ], JSON_UNESCAPED_UNICODE);
        }

        DB::table('pengaturan_pemilihan')->insert($payload);
    }
}
