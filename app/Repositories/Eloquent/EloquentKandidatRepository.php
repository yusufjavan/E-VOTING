<?php

namespace App\Repositories\Eloquent;

use App\Models\Kandidat;
use App\Repositories\KandidatRepository;
use Illuminate\Support\Facades\Schema;

class EloquentKandidatRepository implements KandidatRepository
{
    public function semua(): array
    {
        $orderCol = Schema::hasColumn('kandidat', 'nomor') ? 'nomor' : 'nomor_urut';

        return Kandidat::query()
            ->orderBy($orderCol)
            ->get()
            ->map(fn (Kandidat $k): array => $this->toArray($k))
            ->all();
    }

    public function aktif(): array
    {
        return array_values(array_filter(
            $this->semua(),
            fn (array $k): bool => (bool) ($k['aktif'] ?? false)
        ));
    }

    public function cariById(int|string $id): ?array
    {
        $k = Kandidat::query()->find($id);

        return $k ? $this->toArray($k) : null;
    }

    public function cariByNomorUrut(int $nomorUrut): ?array
    {
        $col = Schema::hasColumn('kandidat', 'nomor') ? 'nomor' : 'nomor_urut';
        $k = Kandidat::query()->where($col, $nomorUrut)->first();

        return $k ? $this->toArray($k) : null;
    }

    public function simpan(array $data): array
    {
        $k = new Kandidat();
        $this->fillModel($k, $data);
        $k->save();

        return $this->toArray($k->fresh());
    }

    public function perbarui(int|string $id, array $data): ?array
    {
        $k = Kandidat::query()->find($id);
        if (! $k) {
            return null;
        }

        $this->fillModel($k, $data);
        $k->save();

        return $this->toArray($k->fresh());
    }

    public function hapus(int|string $id): bool
    {
        $k = Kandidat::query()->find($id);
        if (! $k) {
            return false;
        }

        return (bool) $k->delete();
    }

    private function fillModel(Kandidat $k, array $data): void
    {
        $hasNomor = Schema::hasColumn('kandidat', 'nomor');
        $hasNamaKetua = Schema::hasColumn('kandidat', 'nama_ketua');
        $hasVisiUtama = Schema::hasColumn('kandidat', 'visi_utama');
        $hasProgramKerja = Schema::hasColumn('kandidat', 'program_kerja');
        $hasStatus = Schema::hasColumn('kandidat', 'status');
        $hasFotoPath = Schema::hasColumn('kandidat', 'foto_path');

        if ($hasNomor && isset($data['nomor_urut'])) {
            $k->nomor = (int) $data['nomor_urut'];
        } elseif (! $hasNomor && isset($data['nomor_urut'])) {
            $k->nomor_urut = (int) $data['nomor_urut'];
        }

        if ($hasNamaKetua && isset($data['nama'])) {
            $k->nama_ketua = (string) $data['nama'];
            if (Schema::hasColumn('kandidat', 'nama_wakil')) {
                $k->nama_wakil = null;
            }
        } elseif (! $hasNamaKetua && isset($data['nama'])) {
            $k->nama = (string) $data['nama'];
        }

        if ($hasVisiUtama && isset($data['visi'])) {
            $k->visi_utama = (string) $data['visi'];
            if (Schema::hasColumn('kandidat', 'visi_singkat') && empty($k->visi_singkat)) {
                $k->visi_singkat = mb_substr((string) $data['visi'], 0, 250);
            }
        } elseif (! $hasVisiUtama && isset($data['visi'])) {
            $k->visi = (string) $data['visi'];
        }

        if (isset($data['misi'])) {
            $k->misi = array_values((array) $data['misi']);
        }

        if ($hasProgramKerja && isset($data['program_unggulan'])) {
            $k->program_kerja = array_values((array) $data['program_unggulan']);
        } elseif (! $hasProgramKerja && isset($data['program_unggulan'])) {
            $k->program_unggulan = array_values((array) $data['program_unggulan']);
        }

        if ($hasStatus && isset($data['status'])) {
            $k->status = (string) $data['status'];
        }

        if ($hasFotoPath && isset($data['foto_path'])) {
            $k->foto_path = (string) $data['foto_path'];
        }
        if (isset($data['foto_url'])) {
            $k->foto = (string) $data['foto_url'];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Kandidat $k): array
    {
        $nomor = (int) ($k->nomor ?? $k->nomor_urut ?? 0);
        $namaKetua = (string) ($k->nama_ketua ?? $k->nama ?? '');
        $namaWakil = (string) ($k->nama_wakil ?? '');
        $namaGabung = $namaWakil !== '' ? "{$namaKetua} & {$namaWakil}" : $namaKetua;
        $status = (string) ($k->status ?? 'dipublikasikan');
        $aktif = in_array($status, ['dipublikasikan', 'aktif'], true);

        $fotoPath = $k->foto_path ?? null;
        $fotoUrl = $fotoPath
            ? '/storage/' . ltrim((string) $fotoPath, '/')
            : ($k->foto ? (string) $k->foto : null);

        $program = $k->program_kerja ?? $k->program_unggulan ?? [];
        $programList = collect((array) $program)->map(function ($item): string {
            if (is_array($item)) {
                return (string) ($item['judul'] ?? $item['deskripsi'] ?? json_encode($item));
            }
            return (string) $item;
        })->all();

        return [
            'id' => $k->id,
            'nomor_urut' => $nomor,
            'nama' => $namaGabung,
            'nama_ketua' => $namaKetua,
            'nama_wakil' => $namaWakil,
            'tagline' => (string) ($k->tagline ?? ''),
            'angkatan' => '',
            'fakultas' => (string) ($k->latar_ketua ?? ''),
            'foto_path' => $fotoPath,
            'foto_url' => $fotoUrl,
            'visi' => (string) ($k->visi_utama ?? $k->visi_singkat ?? $k->visi ?? ''),
            'misi' => array_values((array) ($k->misi ?? [])),
            'program_unggulan' => $programList,
            'status' => $status,
            'aktif' => $aktif,
        ];
    }
}
