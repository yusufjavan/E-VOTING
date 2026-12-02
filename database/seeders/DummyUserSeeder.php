<?php

namespace Database\Seeders;

use App\Models\Kandidat;
use App\Models\PengaturanPemilihan;
use App\Models\Pengumuman;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DummyUserSeeder extends Seeder
{
    /**
     * Seed dummy admin, voter accounts, and initial election data if empty.
     */
    public function run(): void
    {
        $now = now();
        $hasAsalInstansi = Schema::hasColumn('users', 'asal_instansi');
        $hasStatusAktif = Schema::hasColumn('users', 'status_aktif');

        $existingNias = DB::table('users')
            ->whereIn('nia_pbsb', array_column($this->dummyAccounts(), 'nia_pbsb'))
            ->pluck('nia_pbsb')
            ->all();

        $existingMap = array_fill_keys($existingNias, true);
        $newRecords = [];

        foreach ($this->dummyAccounts() as $account) {
            if (isset($existingMap[$account['nia_pbsb']])) {
                continue;
            }

            $row = [
                'nia_pbsb' => $account['nia_pbsb'],
                'name' => $account['name'],
                'email' => null,
                'angkatan' => $account['angkatan'],
                'jurusan' => $account['jurusan'],
                'universitas' => $account['universitas'],
                'password' => Hash::make($account['password']),
                'role' => $account['role'],
                'sudah_memilih' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasAsalInstansi) {
                $row['asal_instansi'] = $account['universitas'];
            }

            if ($hasStatusAktif) {
                $row['status_aktif'] = true;
            }

            $newRecords[] = $row;
        }

        if ($newRecords !== []) {
            DB::table('users')->insert($newRecords);
        }

        if (Schema::hasTable('kandidat') && Kandidat::query()->doesntExist()) {
            $this->call(KandidatSeeder::class);
        }

        if (Schema::hasTable('pengaturan_pemilihan')) {
            if (PengaturanPemilihan::query()->doesntExist()) {
                $this->call(PengaturanPemilihanSeeder::class);
            } else {
                $firstSetting = DB::table('pengaturan_pemilihan')->orderBy('id')->first();
                $isStaleDefault = $firstSetting
                    && (string) ($firstSetting->mulai ?? '') === '2026-11-12 08:00:00'
                    && (string) ($firstSetting->selesai ?? '') === '2026-11-14 17:00:00'
                    && empty($firstSetting->pengaturan ?? null);

                if ($isStaleDefault) {
                    $mulai = now('Asia/Jakarta')->addDays(2)->setTime(8, 0, 0);
                    $selesai = now('Asia/Jakarta')->addDays(4)->setTime(17, 0, 0);
                    $update = [
                        'mulai' => $mulai->format('Y-m-d H:i:s'),
                        'selesai' => $selesai->format('Y-m-d H:i:s'),
                        'updated_at' => $now,
                    ];

                    if (Schema::hasColumn('pengaturan_pemilihan', 'pengaturan')) {
                        $update['pengaturan'] = json_encode([
                            'status_pemilihan' => 'belum_dimulai',
                            'waktu_mulai' => $mulai->format('Y-m-d H:i:s'),
                            'waktu_selesai' => $selesai->format('Y-m-d H:i:s'),
                        ], JSON_UNESCAPED_UNICODE);
                    }

                    DB::table('pengaturan_pemilihan')->where('id', $firstSetting->id)->update($update);
                }
            }
        }

        if (Schema::hasTable('pengumuman') && Pengumuman::query()->doesntExist()) {
            $this->call(PengumumanSeeder::class);
        }

        $this->command?->info('Akun dummy login (Admin & Pemilih) siap digunakan.');
    }

    /**
     * Daftar akun dummy untuk keperluan pengujian login.
     *
     * @return list<array{nia_pbsb: string, name: string, angkatan: ?string, jurusan: ?string, universitas: ?string, password: string, role: string}>
     */
    private function dummyAccounts(): array
    {
        return [
            [
                'nia_pbsb' => 'ADMIN001',
                'name' => 'Administrator CSSMoRA',
                'angkatan' => null,
                'jurusan' => null,
                'universitas' => 'Pengurus Pusat CSSMoRA',
                'password' => 'AdminCSSMoRA2026!',
                'role' => 'admin',
            ],
            [
                'nia_pbsb' => 'ADMINDUMMY',
                'name' => 'Admin Dummy CSSMoRA',
                'angkatan' => null,
                'jurusan' => null,
                'universitas' => 'Pengurus Pusat CSSMoRA',
                'password' => 'password123',
                'role' => 'admin',
            ],
            [
                'nia_pbsb' => 'PEMILIH001',
                'name' => 'Budi Santoso (Dummy 1)',
                'angkatan' => '2023',
                'jurusan' => 'Teknik Informatika',
                'universitas' => 'Institut Teknologi Sepuluh Nopember',
                'password' => 'password123',
                'role' => 'pemilih',
            ],
            [
                'nia_pbsb' => 'PEMILIH002',
                'name' => 'Siti Aminah (Dummy 2)',
                'angkatan' => '2024',
                'jurusan' => 'Ilmu Komunikasi',
                'universitas' => 'Universitas Gadjah Mada',
                'password' => 'password123',
                'role' => 'pemilih',
            ],
            [
                'nia_pbsb' => 'PEMILIH003',
                'name' => 'Rizky Pratama (Dummy 3)',
                'angkatan' => '2024',
                'jurusan' => 'Sistem Informasi',
                'universitas' => 'UIN Syarif Hidayatullah Jakarta',
                'password' => 'password123',
                'role' => 'pemilih',
            ],
        ];
    }
}
