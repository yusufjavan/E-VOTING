<?php

namespace App\Repositories\Eloquent;

use App\Models\Pengumuman;
use App\Repositories\PengumumanRepository;
use Carbon\Carbon;

class EloquentPengumumanRepository implements PengumumanRepository
{
    public function semua(): array
    {
        return Pengumuman::query()
            ->orderByDesc('dipublikasikan_pada')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Pengumuman $pengumuman): array => $this->toArray($pengumuman))
            ->all();
    }

    public function aktif(): array
    {
        return Pengumuman::query()
            ->where('dipublikasikan', true)
            ->orderByDesc('dipublikasikan_pada')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Pengumuman $pengumuman): array => $this->toArray($pengumuman))
            ->all();
    }

    public function cariById(int|string $id): ?array
    {
        $pengumuman = Pengumuman::query()->find($id);

        return $pengumuman ? $this->toArray($pengumuman) : null;
    }

    public function simpan(array $data): array
    {
        $dipublikasikanPada = ! empty($data['dipublikasikan_pada'])
            ? Carbon::parse((string) $data['dipublikasikan_pada'])
            : now();

        $pengumuman = Pengumuman::create([
            'judul' => (string) ($data['judul'] ?? ''),
            'isi' => (string) ($data['isi'] ?? ''),
            'kategori' => (string) ($data['kategori'] ?? 'Informasi'),
            'tanggal' => $dipublikasikanPada->toDateString(),
            'dipublikasikan_pada' => $dipublikasikanPada,
            'dipublikasikan' => (bool) ($data['aktif'] ?? $data['dipublikasikan'] ?? true),
        ]);

        return $this->toArray($pengumuman);
    }

    public function perbarui(int|string $id, array $data): ?array
    {
        $pengumuman = Pengumuman::query()->find($id);

        if (! $pengumuman) {
            return null;
        }

        $payload = [];

        foreach (['judul', 'isi', 'kategori'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = (string) $data[$field];
            }
        }

        if (array_key_exists('dipublikasikan_pada', $data) && ! empty($data['dipublikasikan_pada'])) {
            $waktu = Carbon::parse((string) $data['dipublikasikan_pada']);
            $payload['dipublikasikan_pada'] = $waktu;
            $payload['tanggal'] = $waktu->toDateString();
        }

        if (array_key_exists('aktif', $data) || array_key_exists('dipublikasikan', $data)) {
            $payload['dipublikasikan'] = (bool) ($data['aktif'] ?? $data['dipublikasikan']);
        }

        $pengumuman->update($payload);

        return $this->toArray($pengumuman->fresh());
    }

    public function hapus(int|string $id): bool
    {
        $pengumuman = Pengumuman::query()->find($id);

        if (! $pengumuman) {
            return false;
        }

        return (bool) $pengumuman->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Pengumuman $pengumuman): array
    {
        $dipublikasikanPada = $pengumuman->dipublikasikan_pada
            ?? ($pengumuman->tanggal ? Carbon::parse($pengumuman->tanggal) : $pengumuman->created_at);

        return [
            'id' => $pengumuman->id,
            'judul' => (string) $pengumuman->judul,
            'isi' => (string) $pengumuman->isi,
            'kategori' => (string) ($pengumuman->kategori ?? 'Informasi'),
            'dipublikasikan_pada' => $dipublikasikanPada?->toIso8601String() ?? now()->toIso8601String(),
            'aktif' => (bool) $pengumuman->dipublikasikan,
        ];
    }
}
