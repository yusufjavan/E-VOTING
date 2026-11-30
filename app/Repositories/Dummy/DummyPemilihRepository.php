<?php

namespace App\Repositories\Dummy;

use App\Repositories\Dummy\Concerns\UsesDummyStore;
use App\Repositories\PemilihRepository;
use Illuminate\Support\Str;

class DummyPemilihRepository implements PemilihRepository
{
    use UsesDummyStore;

    public function semua(): array
    {
        return array_values(array_map(
            fn (array $pemilih): array => $this->sanitize($pemilih),
            $this->loadStore()
        ));
    }

    public function cariById(int|string $id): ?array
    {
        foreach ($this->loadStore() as $pemilih) {
            if ((string) $pemilih['id'] === (string) $id) {
                return $this->sanitize($pemilih);
            }
        }

        return null;
    }

    public function cariByIdentifier(string $identifier): ?array
    {
        $normalized = mb_strtolower(trim($identifier));

        foreach ($this->loadStore() as $pemilih) {
            $nim = mb_strtolower((string) ($pemilih['nim'] ?? ''));
            $email = mb_strtolower((string) ($pemilih['email'] ?? ''));

            if ($normalized !== '' && ($nim === $normalized || $email === $normalized)) {
                return $this->sanitize($pemilih);
            }
        }

        return null;
    }

    public function verifikasiKredensial(string $identifier, string $kodeAkses): ?array
    {
        $normalized = mb_strtolower(trim($identifier));
        $inputHash = hash('sha256', trim($kodeAkses));

        foreach ($this->loadStore() as $pemilih) {
            $nim = mb_strtolower((string) ($pemilih['nim'] ?? ''));
            $email = mb_strtolower((string) ($pemilih['email'] ?? ''));

            if ($normalized === '' || ($nim !== $normalized && $email !== $normalized)) {
                continue;
            }

            if (! (bool) ($pemilih['status_aktif'] ?? false)) {
                return null;
            }

            $storedHash = (string) ($pemilih['kode_akses_hash'] ?? '');
            if ($storedHash !== '' && hash_equals($storedHash, $inputHash)) {
                return $this->sanitize($pemilih);
            }
        }

        return null;
    }

    public function sudahMemilih(int|string $pemilihId): bool
    {
        foreach ($this->loadStore() as $pemilih) {
            if ((string) $pemilih['id'] === (string) $pemilihId) {
                return (bool) ($pemilih['sudah_memilih'] ?? false);
            }
        }

        return false;
    }

    public function tandaiSudahMemilih(int|string $pemilihId): bool
    {
        $items = $this->loadStore();

        foreach ($items as $index => $pemilih) {
            if ((string) $pemilih['id'] === (string) $pemilihId) {
                if ((bool) ($pemilih['sudah_memilih'] ?? false)) {
                    return false;
                }

                // Catat status partisipasi saja; tanpa kandidat terpilih dan tanpa waktu pencoblosan.
                $items[$index]['sudah_memilih'] = true;
                $this->saveStore($items);

                return true;
            }
        }

        return false;
    }

    public function statistikPartisipasi(): array
    {
        $items = array_filter(
            $this->loadStore(),
            fn (array $pemilih): bool => (bool) ($pemilih['status_aktif'] ?? false)
        );

        $total = count($items);
        $sudah = count(array_filter(
            $items,
            fn (array $pemilih): bool => (bool) ($pemilih['sudah_memilih'] ?? false)
        ));
        $belum = max(0, $total - $sudah);
        $persentase = $total > 0 ? round(($sudah / $total) * 100, 1) : 0.0;

        return [
            'total_pemilih' => $total,
            'sudah_memilih' => $sudah,
            'belum_memilih' => $belum,
            'persentase' => $persentase,
        ];
    }

    public function simpan(array $data): array
    {
        $items = $this->loadStore();
        $kodeAkses = (string) ($data['kode_akses'] ?? Str::upper(Str::random(12)));

        $baru = [
            'id' => $this->nextId($items),
            'nim' => (string) ($data['nim'] ?? ''),
            'nia_pbsb' => (string) ($data['nia_pbsb'] ?? ''),
            'nama' => (string) ($data['nama'] ?? ''),
            'email' => (string) ($data['email'] ?? ''),
            'angkatan' => (string) ($data['angkatan'] ?? ''),
            'asal_instansi' => (string) ($data['asal_instansi'] ?? ''),
            'status_aktif' => (bool) ($data['status_aktif'] ?? true),
            'sudah_memilih' => false,
            'waktu_memilih' => null,
            'kode_akses_hash' => hash('sha256', trim($kodeAkses)),
        ];

        $items[] = $baru;
        $this->saveStore($items);

        return $this->sanitize($baru);
    }

    public function perbarui(int|string $id, array $data): ?array
    {
        $items = $this->loadStore();

        foreach ($items as $index => $pemilih) {
            if ((string) $pemilih['id'] === (string) $id) {
                $allowed = array_intersect_key($data, array_flip([
                    'nim',
                    'nia_pbsb',
                    'nama',
                    'email',
                    'angkatan',
                    'asal_instansi',
                    'status_aktif',
                ]));

                if (isset($data['kode_akses']) && trim((string) $data['kode_akses']) !== '') {
                    $allowed['kode_akses_hash'] = hash('sha256', trim((string) $data['kode_akses']));
                }

                $items[$index] = array_merge($pemilih, $allowed);
                $this->saveStore($items);

                return $this->sanitize($items[$index]);
            }
        }

        return null;
    }

    public function hapus(int|string $id): bool
    {
        $items = $this->loadStore();
        $filtered = array_values(array_filter(
            $items,
            fn (array $pemilih): bool => (string) $pemilih['id'] !== (string) $id
        ));

        if (count($filtered) === count($items)) {
            return false;
        }

        $this->saveStore($filtered);

        return true;
    }

    /**
     * Hapus field kredensial internal sebelum data keluar dari repository.
     *
     * @param  array<string, mixed>  $pemilih
     * @return array<string, mixed>
     */
    protected function sanitize(array $pemilih): array
    {
        // Jangan pernah membocorkan kredensial maupun waktu pencoblosan.
        unset($pemilih['kode_akses_hash'], $pemilih['waktu_memilih']);

        return $pemilih;
    }

    protected function storeKey(): string
    {
        return 'cssmora_dummy_pemilih_v2';
    }

    protected function defaultData(): array
    {
        return [
            [
                'id' => 1,
                'nim' => '202301001',
                'nia_pbsb' => '2023000101',
                'nama' => 'Nadia Kusuma Putri',
                'email' => 'nadia.kusuma@cssmora.test',
                'angkatan' => '2023',
                'asal_instansi' => 'Institut Teknologi Sepuluh Nopember',
                'status_aktif' => true,
                'sudah_memilih' => false,
                'waktu_memilih' => null,
                'kode_akses_hash' => hash('sha256', 'TOKEN-1001'),
            ],
            [
                'id' => 2,
                'nim' => '202301002',
                'nia_pbsb' => '2023000102',
                'nama' => 'Bagas Ramadhan',
                'email' => 'bagas.ramadhan@cssmora.test',
                'angkatan' => '2023',
                'asal_instansi' => 'Universitas Gadjah Mada',
                'status_aktif' => true,
                'sudah_memilih' => true,
                'waktu_memilih' => '2026-11-25T09:15:00+07:00',
                'kode_akses_hash' => hash('sha256', 'TOKEN-1002'),
            ],
            [
                'id' => 3,
                'nim' => '202401003',
                'nia_pbsb' => '2024000103',
                'nama' => 'Aisyah Zahra',
                'email' => 'aisyah.zahra@cssmora.test',
                'angkatan' => '2024',
                'asal_instansi' => 'Universitas Indonesia',
                'status_aktif' => true,
                'sudah_memilih' => true,
                'waktu_memilih' => '2026-11-25T10:02:00+07:00',
                'kode_akses_hash' => hash('sha256', 'TOKEN-1003'),
            ],
            [
                'id' => 4,
                'nim' => '202401004',
                'nia_pbsb' => '2024000104',
                'nama' => 'Dimas Saputra',
                'email' => 'dimas.saputra@cssmora.test',
                'angkatan' => '2024',
                'asal_instansi' => 'Universitas Islam Negeri Alauddin Makassar',
                'status_aktif' => true,
                'sudah_memilih' => false,
                'waktu_memilih' => null,
                'kode_akses_hash' => hash('sha256', 'TOKEN-1004'),
            ],
            [
                'id' => 5,
                'nim' => '202501005',
                'nia_pbsb' => '2025000105',
                'nama' => 'Hana Pertiwi',
                'email' => 'hana.pertiwi@cssmora.test',
                'angkatan' => '2025',
                'asal_instansi' => 'Universitas Mataram',
                'status_aktif' => false,
                'sudah_memilih' => false,
                'waktu_memilih' => null,
                'kode_akses_hash' => hash('sha256', 'TOKEN-1005'),
            ],
            [
                'id' => 6,
                'nim' => '202301006',
                'nia_pbsb' => '2023000106',
                'nama' => 'Farhan Akbar',
                'email' => 'farhan.akbar@cssmora.test',
                'angkatan' => '2023',
                'asal_instansi' => 'Institut Pertanian Bogor',
                'status_aktif' => true,
                'sudah_memilih' => true,
                'waktu_memilih' => '2026-11-25T11:20:00+07:00',
                'kode_akses_hash' => hash('sha256', 'TOKEN-1006'),
            ],
            [
                'id' => 7,
                'nim' => '202401007',
                'nia_pbsb' => '2024000107',
                'nama' => 'Siti Khadijah',
                'email' => 'siti.khadijah@cssmora.test',
                'angkatan' => '2024',
                'asal_instansi' => 'Universitas Islam Negeri Sunan Kalijaga Yogyakarta',
                'status_aktif' => true,
                'sudah_memilih' => false,
                'waktu_memilih' => null,
                'kode_akses_hash' => hash('sha256', 'TOKEN-1007'),
            ],
            [
                'id' => 8,
                'nim' => '202201008',
                'nia_pbsb' => '2022000108',
                'nama' => 'Rizky Maulana',
                'email' => 'rizky.maulana@cssmora.test',
                'angkatan' => '2022',
                'asal_instansi' => 'Universitas Airlangga',
                'status_aktif' => true,
                'sudah_memilih' => true,
                'waktu_memilih' => '2026-11-25T13:45:00+07:00',
                'kode_akses_hash' => hash('sha256', 'TOKEN-1008'),
            ],
            [
                'id' => 9,
                'nim' => '202301009',
                'nia_pbsb' => '2023000109',
                'nama' => 'Fikri Ramadhan',
                'email' => 'fikri.ramadhan@cssmora.test',
                'angkatan' => '2023',
                'asal_instansi' => 'Universitas Islam Negeri Raden Fatah Palembang',
                'status_aktif' => true,
                'sudah_memilih' => true,
                'waktu_memilih' => '2026-11-25T14:10:00+07:00',
                'kode_akses_hash' => hash('sha256', 'TOKEN-1009'),
            ],
            [
                'id' => 10,
                'nim' => '202501010',
                'nia_pbsb' => '2025000110',
                'nama' => 'Zahra Amalia',
                'email' => 'zahra.amalia@cssmora.test',
                'angkatan' => '2025',
                'asal_instansi' => 'Universitas Islam Negeri Syarif Hidayatullah Jakarta',
                'status_aktif' => false,
                'sudah_memilih' => false,
                'waktu_memilih' => null,
                'kode_akses_hash' => hash('sha256', 'TOKEN-1010'),
            ],
        ];
    }
}
