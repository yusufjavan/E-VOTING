<?php

namespace App\Support;

class RegionalCssmora
{
    /**
     * Daftar pembagian regional CSSMoRA berdasarkan kota/provinsi universitas.
     *
     * @return array<string, array{key: string, kode: string, wilayah: string, nama: string, instansi: array<int, string>}>
     */
    public static function regions(): array
    {
        return [
            'regional-1' => [
                'key' => 'regional-1',
                'kode' => 'Regional 1',
                'wilayah' => 'Jakarta, Banten, dan Jawa Barat',
                'nama' => 'Regional 1 - Jakarta, Banten, dan Jawa Barat',
                'instansi' => [
                    'Institut Pertanian Bogor',
                    'Universitas Islam Negeri Syarif Hidayatullah Jakarta',
                    'Universitas Pendidikan Indonesia',
                    'Universitas Islam Negeri Sunan Gunung Djati Bandung',
                    "Ma'had Aly Kebon Jambu Cirebon",
                    "Ma'had Aly Sa'iidusshiddiqiyah Jakarta",
                    'Universitas Islam Nusantara',
                    'Universitas Negeri Jakarta',
                    'Universitas Indonesia',
                    'Universitas Nahdlatul Ulama Indonesia',
                    "Institut Ilmu Al-Qur'an Jakarta",
                    "Universitas Perguruan Tinggi Ilmu Al-Qur'an",
                ],
            ],
            'regional-2' => [
                'key' => 'regional-2',
                'kode' => 'Regional 2',
                'wilayah' => 'Yogyakarta dan Jawa Tengah',
                'nama' => 'Regional 2 - Yogyakarta dan Jawa Tengah',
                'instansi' => [
                    'Universitas Gadjah Mada',
                    'Universitas Islam Negeri Walisongo Semarang',
                    'Universitas Islam Negeri Sunan Kalijaga Yogyakarta',
                    "Ma'had Aly Pesantren Maslakul Huda fi Ushul al-Fiqh Pati",
                    'Universitas Wahid Hasyim Semarang',
                    "Universitas Sains Al-Qur'an Wonosobo",
                    'Universitas Negeri Semarang',
                ],
            ],
            'regional-3' => [
                'key' => 'regional-3',
                'kode' => 'Regional 3',
                'wilayah' => 'Jawa Timur',
                'nama' => 'Regional 3 - Jawa Timur',
                'instansi' => [
                    'Institut Teknologi Sepuluh Nopember',
                    'Universitas Islam Negeri Sunan Ampel Surabaya',
                    'Universitas Airlangga',
                    'Universitas Islam Negeri Maulana Malik Ibrahim Malang',
                    'Universitas Islam Malang',
                    "Ma'had Aly Salafiyah Syafi'iyah Situbondo",
                    "Ma'had Aly Hasyim Asy'ari Jombang",
                    'Universitas Nahdlatul Ulama Surabaya',
                    'Universitas Negeri Surabaya',
                    "Ma'had Aly Lirboyo",
                ],
            ],
            'regional-4' => [
                'key' => 'regional-4',
                'kode' => 'Regional 4',
                'wilayah' => 'Sulawesi Selatan',
                'nama' => 'Regional 4 - Sulawesi Selatan',
                'instansi' => [
                    'Universitas Islam Negeri Alauddin Makassar',
                    "Ma'had Aly As'adiyah Sengkang",
                    'Universitas Islam Makassar',
                ],
            ],
            'regional-istimewa' => [
                'key' => 'regional-istimewa',
                'kode' => 'Regional Istimewa',
                'wilayah' => 'Sumatera Selatan dan Nusa Tenggara Barat',
                'nama' => 'Regional Istimewa - Sumatera Selatan dan Nusa Tenggara Barat',
                'instansi' => [
                    'Universitas Mataram',
                    'Universitas Islam Negeri Raden Fatah Palembang',
                ],
            ],
        ];
    }

    /**
     * Ambil seluruh daftar asal instansi dari semua regional.
     *
     * @return array<int, string>
     */
    public static function semuaInstansi(): array
    {
        $list = [];
        foreach (self::regions() as $region) {
            foreach ($region['instansi'] as $instansi) {
                $list[] = $instansi;
            }
        }

        return $list;
    }

    /**
     * Ambil daftar asal instansi untuk regional tertentu (atau semua jika kosong).
     *
     * @return array<int, string>
     */
    public static function instansiUntukRegion(?string $regionKey): array
    {
        if ($regionKey !== null && $regionKey !== '' && isset(self::regions()[$regionKey])) {
            return self::regions()[$regionKey]['instansi'];
        }

        return self::semuaInstansi();
    }

    /**
     * Cari metadata regional berdasarkan nama atau singkatan asal instansi.
     *
     * @return array{key: string, kode: string, wilayah: string, nama: string}|null
     */
    public static function regionUntukInstansi(?string $instansi): ?array
    {
        $needle = mb_strtolower(trim((string) $instansi));
        if ($needle === '') {
            return null;
        }

        $aliases = [
            'ipb' => 'Institut Pertanian Bogor',
            'uin jakarta' => 'Universitas Islam Negeri Syarif Hidayatullah Jakarta',
            'upi' => 'Universitas Pendidikan Indonesia',
            'uin bandung' => 'Universitas Islam Negeri Sunan Gunung Djati Bandung',
            'uninus' => 'Universitas Islam Nusantara',
            'unj' => 'Universitas Negeri Jakarta',
            'ui' => 'Universitas Indonesia',
            'unusia' => 'Universitas Nahdlatul Ulama Indonesia',
            'iiq' => "Institut Ilmu Al-Qur'an Jakarta",
            'ptiq' => "Universitas Perguruan Tinggi Ilmu Al-Qur'an",
            'ugm' => 'Universitas Gadjah Mada',
            'uin walisongo' => 'Universitas Islam Negeri Walisongo Semarang',
            'uin suka' => 'Universitas Islam Negeri Sunan Kalijaga Yogyakarta',
            'uin sunan kalijaga' => 'Universitas Islam Negeri Sunan Kalijaga Yogyakarta',
            'unwahas' => 'Universitas Wahid Hasyim Semarang',
            'unsiq' => "Universitas Sains Al-Qur'an Wonosobo",
            'unnes' => 'Universitas Negeri Semarang',
            'its' => 'Institut Teknologi Sepuluh Nopember',
            'uinsa' => 'Universitas Islam Negeri Sunan Ampel Surabaya',
            'unair' => 'Universitas Airlangga',
            'uin malang' => 'Universitas Islam Negeri Maulana Malik Ibrahim Malang',
            'unisma' => 'Universitas Islam Malang',
            'unusa' => 'Universitas Nahdlatul Ulama Surabaya',
            'unesa' => 'Universitas Negeri Surabaya',
            'uinam' => 'Universitas Islam Negeri Alauddin Makassar',
            'uim' => 'Universitas Islam Makassar',
            'unram' => 'Universitas Mataram',
            'uin raden fatah' => 'Universitas Islam Negeri Raden Fatah Palembang',
        ];

        $resolved = $aliases[$needle] ?? trim((string) $instansi);
        $resolvedLower = mb_strtolower($resolved);

        foreach (self::regions() as $region) {
            foreach ($region['instansi'] as $item) {
                if (mb_strtolower($item) === $resolvedLower) {
                    return [
                        'key' => $region['key'],
                        'kode' => $region['kode'],
                        'wilayah' => $region['wilayah'],
                        'nama' => $region['nama'],
                    ];
                }
            }
        }

        return null;
    }
}
