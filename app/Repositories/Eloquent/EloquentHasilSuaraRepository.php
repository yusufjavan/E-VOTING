<?php

namespace App\Repositories\Eloquent;

use App\Models\Suara;
use App\Repositories\HasilSuaraRepository;
use Illuminate\Support\Facades\DB;

class EloquentHasilSuaraRepository implements HasilSuaraRepository
{
    public function semua(): array
    {
        return Suara::query()
            ->select('kandidat_id', DB::raw('COUNT(*) as total'))
            ->groupBy('kandidat_id')
            ->pluck('total', 'kandidat_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    public function suaraUntukKandidat(int|string $kandidatId): int
    {
        return Suara::query()
            ->where('kandidat_id', $kandidatId)
            ->count();
    }

    public function tambahSuara(int|string $kandidatId): int
    {
        Suara::create([
            'kandidat_id' => $kandidatId,
        ]);

        return $this->suaraUntukKandidat($kandidatId);
    }

    public function totalSuaraMasuk(): int
    {
        return Suara::query()->count();
    }

    public function ringkasanHasil(array $kandidatList): array
    {
        $suara = $this->semua();
        $total = $this->totalSuaraMasuk();
        $ringkasan = [];

        foreach ($kandidatList as $kandidat) {
            $id = (string) $kandidat['id'];
            $jumlah = (int) ($suara[$id] ?? $suara[(int) $id] ?? 0);
            $persentase = $total > 0 ? round(($jumlah / $total) * 100, 1) : 0.0;

            $ringkasan[] = [
                'kandidat_id' => $kandidat['id'],
                'nomor_urut' => $kandidat['nomor_urut'] ?? null,
                'nama' => $kandidat['nama'] ?? '',
                'jumlah_suara' => $jumlah,
                'persentase' => $persentase,
            ];
        }

        return $ringkasan;
    }
}
