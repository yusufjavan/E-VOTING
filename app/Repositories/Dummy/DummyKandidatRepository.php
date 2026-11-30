<?php

namespace App\Repositories\Dummy;

use App\Repositories\Dummy\Concerns\UsesDummyStore;
use App\Repositories\KandidatRepository;

class DummyKandidatRepository implements KandidatRepository
{
    use UsesDummyStore;

    public function semua(): array
    {
        $items = $this->loadStore();

        usort(
            $items,
            fn (array $a, array $b): int => ((int) ($a['nomor_urut'] ?? 0)) <=> ((int) ($b['nomor_urut'] ?? 0))
        );

        return array_values($items);
    }

    public function aktif(): array
    {
        return array_values(array_filter(
            $this->semua(),
            fn (array $kandidat): bool => (bool) ($kandidat['aktif'] ?? false)
        ));
    }

    public function cariById(int|string $id): ?array
    {
        foreach ($this->loadStore() as $kandidat) {
            if ((string) $kandidat['id'] === (string) $id) {
                return $kandidat;
            }
        }

        return null;
    }

    public function cariByNomorUrut(int $nomorUrut): ?array
    {
        foreach ($this->loadStore() as $kandidat) {
            if ((int) ($kandidat['nomor_urut'] ?? 0) === $nomorUrut) {
                return $kandidat;
            }
        }

        return null;
    }

    public function simpan(array $data): array
    {
        $items = $this->loadStore();

        $baru = $this->susunRecord([
            'id' => $this->nextId($items),
            'nomor_urut' => $data['nomor_urut'] ?? (count($items) + 1),
        ] + $data);

        $items[] = $baru;
        $this->saveStore($items);

        return $baru;
    }

    public function perbarui(int|string $id, array $data): ?array
    {
        $items = $this->loadStore();

        foreach ($items as $index => $kandidat) {
            if ((string) $kandidat['id'] === (string) $id) {
                $items[$index] = $this->susunRecord(
                    array_merge($kandidat, $data, ['id' => $kandidat['id']])
                );
                $this->saveStore($items);

                return $items[$index];
            }
        }

        return null;
    }

    public function hapus(int|string $id): bool
    {
        $items = $this->loadStore();
        $filtered = array_values(array_filter(
            $items,
            fn (array $kandidat): bool => (string) $kandidat['id'] !== (string) $id
        ));

        if (count($filtered) === count($items)) {
            return false;
        }

        $this->saveStore($filtered);

        return true;
    }

    /**
     * Susun satu record kandidat (satu orang, calon Ketua).
     *
     * Field turunan `aktif` selalu dihitung ulang dari `status` agar halaman
     * publik dan layanan pemungutan suara yang membaca `aktif` tetap konsisten.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function susunRecord(array $data): array
    {
        $status = ($data['status'] ?? 'draft') === 'dipublikasikan' ? 'dipublikasikan' : 'draft';

        return [
            'id' => $data['id'],
            'nomor_urut' => (int) ($data['nomor_urut'] ?? 0),
            'nama' => trim((string) ($data['nama'] ?? '')),
            'tagline' => (string) ($data['tagline'] ?? ''),
            'foto_url' => $data['foto_url'] ?? null,
            'foto_path' => $data['foto_path'] ?? null,
            'visi' => (string) ($data['visi'] ?? ''),
            'misi' => array_values((array) ($data['misi'] ?? [])),
            'program_unggulan' => array_values((array) ($data['program_unggulan'] ?? [])),
            'status' => $status,
            'aktif' => $status === 'dipublikasikan',
        ];
    }

    protected function storeKey(): string
    {
        return 'cssmora_dummy_kandidat_v2';
    }

    protected function defaultData(): array
    {
        return [
            $this->susunRecord([
                'id' => 1,
                'nomor_urut' => 1,
                'nama' => 'Muhammad Ilham',
                'visi' => 'CSSMoRA yang inklusif, progresif, dan berdampak bagi seluruh anggota.',
                'misi' => [
                    'Menguatkan kolaborasi antaranggota.',
                    'Memperluas akses pengembangan diri.',
                    'Mewujudkan tata kelola yang transparan.',
                ],
                'program_unggulan' => [
                    'Forum Aspirasi Anggota',
                    'Mentoring Akademik',
                    'CSSMoRA Mengabdi',
                ],
                'status' => 'dipublikasikan',
            ]),
            $this->susunRecord([
                'id' => 2,
                'nomor_urut' => 2,
                'nama' => 'Ahmad Zaki',
                'visi' => 'Bersama membangun CSSMoRA yang berdaya, berintegritas, dan berkelanjutan.',
                'misi' => [
                    'Membangun ruang aspirasi yang terbuka.',
                    'Mengembangkan potensi akademik anggota.',
                    'Menghadirkan pengabdian yang nyata.',
                ],
                'program_unggulan' => [
                    'Forum Aspirasi Anggota',
                    'Mentoring Akademik',
                    'CSSMoRA Mengabdi',
                ],
                'status' => 'dipublikasikan',
            ]),
        ];
    }
}
