<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Demo Admin
        // Nama: Ahmad Fauzan
        // Email: admin@cssmora.test
        // NIA PBSB: ADMIN001
        // Password: password
        // Role: admin
        User::updateOrCreate(
            ['email' => 'admin@cssmora.test'],
            [
                'nim' => null,
                'name' => 'Ahmad Fauzan',
                'nia_pbsb' => 'ADMIN001',
                'angkatan' => null,
                'asal_instansi' => 'Pengurus Pusat CSSMoRA',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'role' => 'admin',
                'status_aktif' => true,
                'sudah_memilih' => false,
                'waktu_memilih' => null,
            ]
        );

        // Akun Demo Pemilih
        // Nama: Ahmad Fauzi
        // NIA PBSB: 2026000001
        // Password: password
        // Role: pemilih
        //

        // 10 Pemilih contoh — termasuk akun demo "Ahmad Fauzi"
        $pemilih = [
            ['nim' => '202301001', 'nia_pbsb' => '2026000001', 'name' => 'Ahmad Fauzi',     'email' => 'fauzi@cssmora.test',   'angkatan' => '2023', 'asal_instansi' => 'Institut Teknologi Sepuluh Nopember',          'status_aktif' => true,  'sudah_memilih' => false, 'waktu_memilih' => null],
            ['nim' => '202301002', 'nia_pbsb' => '2026000002', 'name' => 'Siti Nurhaliza',  'email' => 'siti@cssmora.test',    'angkatan' => '2023', 'asal_instansi' => 'Universitas Gadjah Mada',                      'status_aktif' => true,  'sudah_memilih' => true,  'waktu_memilih' => '2026-11-25 09:15:00'],
            ['nim' => '202401003', 'nia_pbsb' => '2026000003', 'name' => 'Muhammad Rizky',  'email' => 'rizky@cssmora.test',   'angkatan' => '2024', 'asal_instansi' => 'Universitas Indonesia',                        'status_aktif' => true,  'sudah_memilih' => true,  'waktu_memilih' => '2026-11-25 10:02:00'],
            ['nim' => '202401004', 'nia_pbsb' => '2026000004', 'name' => 'Nur Aisyah',      'email' => 'aisyah@cssmora.test',  'angkatan' => '2024', 'asal_instansi' => 'Universitas Islam Negeri Alauddin Makassar',   'status_aktif' => true,  'sudah_memilih' => false, 'waktu_memilih' => null],
            ['nim' => '202501005', 'nia_pbsb' => '2026000005', 'name' => 'Bagas Ramadhan',  'email' => 'bagas@cssmora.test',   'angkatan' => '2025', 'asal_instansi' => 'Universitas Mataram',                          'status_aktif' => false, 'sudah_memilih' => false, 'waktu_memilih' => null],
            ['nim' => '202301006', 'nia_pbsb' => '2026000006', 'name' => 'Dina Maulida',    'email' => 'dina@cssmora.test',    'angkatan' => '2023', 'asal_instansi' => 'Institut Pertanian Bogor',                     'status_aktif' => true,  'sudah_memilih' => true,  'waktu_memilih' => '2026-11-25 11:20:00'],
            ['nim' => '202401007', 'nia_pbsb' => '2026000007', 'name' => 'Fajar Hidayat',   'email' => 'fajar@cssmora.test',   'angkatan' => '2024', 'asal_instansi' => 'Universitas Islam Negeri Sunan Kalijaga Yogyakarta', 'status_aktif' => true, 'sudah_memilih' => false, 'waktu_memilih' => null],
            ['nim' => '202201008', 'nia_pbsb' => '2026000008', 'name' => 'Lestari Dewi',    'email' => 'lestari@cssmora.test', 'angkatan' => '2022', 'asal_instansi' => 'Universitas Airlangga',                        'status_aktif' => true,  'sudah_memilih' => true,  'waktu_memilih' => '2026-11-25 13:45:00'],
            ['nim' => '202301009', 'nia_pbsb' => '2026000009', 'name' => 'Rendi Kurniawan', 'email' => 'rendi@cssmora.test',   'angkatan' => '2023', 'asal_instansi' => 'Universitas Islam Negeri Raden Fatah Palembang', 'status_aktif' => true, 'sudah_memilih' => true,  'waktu_memilih' => '2026-11-25 14:10:00'],
            ['nim' => '202501010', 'nia_pbsb' => '2026000010', 'name' => 'Zahra Amalia',    'email' => 'zahra@cssmora.test',   'angkatan' => '2025', 'asal_instansi' => 'Universitas Islam Negeri Syarif Hidayatullah Jakarta', 'status_aktif' => false, 'sudah_memilih' => false, 'waktu_memilih' => null],
        ];

        foreach ($pemilih as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'nim' => $data['nim'],
                    'nia_pbsb' => $data['nia_pbsb'],
                    'name' => $data['name'],
                    'angkatan' => $data['angkatan'],
                    'asal_instansi' => $data['asal_instansi'],
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                    'role' => 'pemilih',
                    'status_aktif' => $data['status_aktif'],
                    'sudah_memilih' => $data['sudah_memilih'],
                    'waktu_memilih' => $data['waktu_memilih'],
                ]
            );
        }
    }
}
