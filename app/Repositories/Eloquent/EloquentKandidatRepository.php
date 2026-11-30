<?php

namespace App\Repositories\Eloquent;

use App\Models\Kandidat;
use App\Repositories\KandidatRepository;

class EloquentKandidatRepository implements KandidatRepository
{
    public function semua(): array
    {
        return Kandidat::query()
            ->orderBy('nomor')
            ->get()
            ->map(fn (Kandidat $kandidat): array => $this->toArray($kandidat))
            ->all();
    }

    public function aktif(): array
    {
        return Kandidat::query()
            ->where('status', 'dipublikasikan')
            ->orderBy('nomor')
            ->get()
            ->map(fn (Kandidat $kandidat): array => $this->toArray($kandidat))
            ->all();
    }

    public function cariById(int|string $id): ?array
    {
        $kandidat = Kandidat::query()->find($id);

        return $kandidat ? $this->toArray($kandidat) : null;
    }

    public function cariByNomorUrut(int $nomorUrut): ?array
    {
        $kandidat = Kandidat::query()->where('nomor', $nomorUrut)->first();

        return $kandidat ? $this->toArray($kandidat) : null;
    }

    public function simpan(array $data): array
    {
        $nomor = (int) ($data['nomor_urut'] ?? $data['nomor'] ?? (Kandidat::query()->max('nomor') + 1));
        $visi = (string) ($data['visi'] ?? $data['visi_utama'] ?? '');
        $status = ($data['status'] ?? 'draft') === 'dipublikasikan' ? 'dipublikasikan' : 'draft';

        $kandidat = Kandidat::create([
            'nomor' => $nomor,
            'nama_ketua' => trim((string) ($data['nama'] ?? $data['nama_ketua'] ?? '')),
            'nama_wakil' => $data['nama_wakil'] ?? null,
            'foto' => $data['foto_url'] ?? $data['foto'] ?? null,
            'foto_path' => $data['foto_path'] ?? null,
            'tagline' => $data['tagline'] ?? '',
            'latar_ketua' => $data['latar_ketua'] ?? '',
            'latar_wakil' => $data['latar_wakil'] ?? '',
            'visi_singkat' => $data['visi_singkat'] ?? $visi,
            'visi_utama' => $visi,
            'misi' => array_values((array) ($data['misi'] ?? [])),
            'program_kerja' => array_values((array) ($data['program_unggulan'] ?? $data['program_kerja'] ?? [])),
            'status' => $status,
        ]);

        return $this->toArray($kandidat);
    }

    public function perbarui(int|string $id, array $data): ?array
    {
        $kandidat = Kandidat::query()->find($id);

        if (! $kandidat) {
            return null;
        }

        $payload = [];

        if (array_key_exists('nomor_urut', $data) || array_key_exists('nomor', $data)) {
            $payload['nomor'] = (int) ($data['nomor_urut'] ?? $data['nomor']);
        }
        if (array_key_exists('nama', $data) || array_key_exists('nama_ketua', $data)) {
            $payload['nama_ketua'] = trim((string) ($data['nama'] ?? $data['nama_ketua']));
        }
        if (array_key_exists('tagline', $data)) {
            $payload['tagline'] = (string) ($data['tagline'] ?? '');
        }
        if (array_key_exists('foto_url', $data) || array_key_exists('foto', $data)) {
            $payload['foto'] = $data['foto_url'] ?? $data['foto'];
        }
        if (array_key_exists('foto_path', $data)) {
            $payload['foto_path'] = $data['foto_path'];
        }
        if (array_key_exists('visi', $data) || array_key_exists('visi_utama', $data)) {
            $visi = (string) ($data['visi'] ?? $data['visi_utama'] ?? '');
            $payload['visi_utama'] = $visi;
            $payload['visi_singkat'] = $visi;
        }
        if (array_key_exists('misi', $data)) {
            $payload['misi'] = array_values((array) $data['misi']);
        }
        if (array_key_exists('program_unggulan', $data) || array_key_exists('program_kerja', $data)) {
            $payload['program_kerja'] = array_values((array) ($data['program_unggulan'] ?? $data['program_kerja']));
        }
        if (array_key_exists('status', $data)) {
            $payload['status'] = $data['status'] === 'dipublikasikan' ? 'dipublikasikan' : 'draft';
        }

        $kandidat->update($payload);

        return $this->toArray($kandidat->fresh());
    }

    public function hapus(int|string $id): bool
    {
        $kandidat = Kandidat::query()->find($id);

        if (! $kandidat) {
            return false;
        }

        return (bool) $kandidat->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Kandidat $kandidat): array
    {
        $status = ($kandidat->status ?? 'dipublikasikan') === 'dipublikasikan' ? 'dipublikasikan' : 'draft';

        $programUnggulan = array_map(
            fn (mixed $item): string => is_array($item)
                ? (string) ($item['judul'] ?? '')
                : (string) $item,
            (array) ($kandidat->program_kerja ?? [])
        );

        return [
            'id' => $kandidat->id,
            'nomor_urut' => (int) $kandidat->nomor,
            'nama' => (string) $kandidat->nama_ketua,
            'tagline' => (string) ($kandidat->tagline ?? ''),
            'foto_url' => $kandidat->foto,
            'foto_path' => $kandidat->foto_path,
            'visi' => (string) ($kandidat->visi_utama ?? $kandidat->visi_singkat ?? ''),
            'misi' => array_values((array) ($kandidat->misi ?? [])),
            'program_unggulan' => array_values(array_filter($programUnggulan, fn (string $v): bool => $v !== '')),
            'status' => $status,
            'aktif' => $status === 'dipublikasikan',
        ];
    }
}
