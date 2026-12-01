<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\PemilihRepository;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class EloquentPemilihRepository implements PemilihRepository
{
    public function semua(): array
    {
        return User::query()
            ->where('role', 'pemilih')
            ->orderBy('id')
            ->get()
            ->map(fn (User $u): array => $this->toArray($u))
            ->all();
    }

    public function cariById(int|string $id): ?array
    {
        $u = User::query()->where('role', 'pemilih')->find($id);

        return $u ? $this->toArray($u) : null;
    }

    public function cariByIdentifier(string $identifier): ?array
    {
        $u = User::query()
            ->where('role', 'pemilih')
            ->where('nia_pbsb', $identifier)
            ->first();

        return $u ? $this->toArray($u) : null;
    }

    public function verifikasiKredensial(string $identifier, string $kodeAkses): ?array
    {
        $u = User::query()
            ->where('role', 'pemilih')
            ->where('nia_pbsb', $identifier)
            ->first();

        if (! $u || ! Hash::check($kodeAkses, $u->password)) {
            return null;
        }

        return $this->toArray($u);
    }

    public function sudahMemilih(int|string $pemilihId): bool
    {
        return (bool) User::query()->where('id', $pemilihId)->value('sudah_memilih');
    }

    public function tandaiSudahMemilih(int|string $pemilihId): bool
    {
        $update = ['sudah_memilih' => true];
        if (Schema::hasColumn('users', 'waktu_memilih')) {
            $update['waktu_memilih'] = now();
        }

        return User::query()
            ->where('id', $pemilihId)
            ->where('sudah_memilih', false)
            ->update($update) > 0;
    }

    public function statistikPartisipasi(): array
    {
        $total = User::query()->where('role', 'pemilih')->count();
        $sudah = User::query()->where('role', 'pemilih')->where('sudah_memilih', true)->count();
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
        $u = User::query()->create([
            'name' => $data['nama'] ?? $data['name'] ?? '',
            'nia_pbsb' => $data['nia_pbsb'] ?? null,
            'email' => null,
            'password' => Hash::make((string) ($data['kode_akses'] ?? $data['password'] ?? 'password')),
            'role' => 'pemilih',
            'sudah_memilih' => false,
        ]);

        return $this->toArray($u);
    }

    public function perbarui(int|string $id, array $data): ?array
    {
        $u = User::query()->where('role', 'pemilih')->find($id);
        if (! $u) {
            return null;
        }

        $u->update($data);

        return $this->toArray($u->fresh());
    }

    public function hapus(int|string $id): bool
    {
        return User::query()->where('role', 'pemilih')->where('id', $id)->delete() > 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(User $u): array
    {
        return [
            'id' => $u->id,
            'nama' => $u->name,
            'nia_pbsb' => $u->nia_pbsb,
            'angkatan' => $u->angkatan,
            'asal_instansi' => $u->asal_instansi ?? $u->universitas,
            'sudah_memilih' => (bool) $u->sudah_memilih,
        ];
    }
}
