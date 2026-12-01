<?php

namespace App\Repositories\Eloquent;

use App\Models\Pengumuman;
use App\Repositories\PengumumanRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class EloquentPengumumanRepository implements PengumumanRepository
{
    public function semua(): array
    {
        return Pengumuman::query()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Pengumuman $p): array => $this->toArray($p))
            ->all();
    }

    public function aktif(): array
    {
        return Pengumuman::query()
            ->where('dipublikasikan', true)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Pengumuman $p): array => $this->toArray($p))
            ->all();
    }

    public function cariById(int|string $id): ?array
    {
        $p = Pengumuman::query()->find($id);

        return $p ? $this->toArray($p) : null;
    }

    public function simpan(array $data): array
    {
        $p = new Pengumuman();
        $this->fillModel($p, $data);
        $p->save();

        return $this->toArray($p->fresh());
    }

    public function perbarui(int|string $id, array $data): ?array
    {
        $p = Pengumuman::query()->find($id);
        if (! $p) {
            return null;
        }

        $this->fillModel($p, $data);
        $p->save();

        return $this->toArray($p->fresh());
    }

    public function hapus(int|string $id): bool
    {
        $p = Pengumuman::query()->find($id);
        if (! $p) {
            return false;
        }

        return (bool) $p->delete();
    }

    private function fillModel(Pengumuman $p, array $data): void
    {
        if (isset($data['judul'])) {
            $p->judul = (string) $data['judul'];
        }
        if (isset($data['isi'])) {
            $p->isi = (string) $data['isi'];
        }
        if (Schema::hasColumn('pengumuman', 'kategori') && isset($data['kategori'])) {
            $p->kategori = (string) $data['kategori'];
        }

        $tgl = $data['dipublikasikan_pada'] ?? $data['tanggal'] ?? now();
        $dt = Carbon::parse((string) $tgl, 'Asia/Jakarta');
        $p->tanggal = $dt->format('Y-m-d');

        if (Schema::hasColumn('pengumuman', 'dipublikasikan_pada')) {
            $p->dipublikasikan_pada = $dt;
        }

        if (isset($data['aktif'])) {
            $p->dipublikasikan = (bool) $data['aktif'];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Pengumuman $p): array
    {
        $pubDate = $p->dipublikasikan_pada ?? $p->tanggal ?? $p->created_at ?? now();

        return [
            'id' => $p->id,
            'judul' => (string) $p->judul,
            'isi' => (string) $p->isi,
            'kategori' => (string) ($p->kategori ?? 'Informasi'),
            'dipublikasikan_pada' => Carbon::parse($pubDate)->toIso8601String(),
            'aktif' => (bool) $p->dipublikasikan,
        ];
    }
}
