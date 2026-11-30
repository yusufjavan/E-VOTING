<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\PemilihRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EloquentPemilihRepository implements PemilihRepository
{
    public function semua(): array
    {
        return $this->pemilihQuery()
            ->orderBy('id')
            ->get()
            ->map(fn (User $user): array => $this->toArray($user))
            ->all();
    }

    public function cariById(int|string $id): ?array
    {
        $user = $this->pemilihQuery()->find($id);

        return $user ? $this->toArray($user) : null;
    }

    public function cariByIdentifier(string $identifier): ?array
    {
        $user = $this->findByIdentifier($identifier);

        return $user ? $this->toArray($user) : null;
    }

    public function verifikasiKredensial(string $identifier, string $kodeAkses): ?array
    {
        $user = $this->findByIdentifier($identifier);

        if (! $user || ! $user->status_aktif) {
            return null;
        }

        if (! Hash::check(trim($kodeAkses), $user->password)) {
            return null;
        }

        return $this->toArray($user);
    }

    public function sudahMemilih(int|string $pemilihId): bool
    {
        return (bool) $this->pemilihQuery()
            ->whereKey($pemilihId)
            ->value('sudah_memilih');
    }

    public function tandaiSudahMemilih(int|string $pemilihId): bool
    {
        $updated = $this->pemilihQuery()
            ->whereKey($pemilihId)
            ->where('sudah_memilih', false)
            ->update([
                'sudah_memilih' => true,
            ]);

        return $updated > 0;
    }

    public function statistikPartisipasi(): array
    {
        $baseQuery = $this->pemilihQuery()->where('status_aktif', true);
        $total = (clone $baseQuery)->count();
        $sudah = (clone $baseQuery)->where('sudah_memilih', true)->count();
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
        $kodeAkses = trim((string) ($data['kode_akses'] ?? ''));

        $user = User::create([
            'nim' => $data['nim'] ?? null,
            'nia_pbsb' => $data['nia_pbsb'] ?? null,
            'name' => (string) ($data['nama'] ?? $data['name'] ?? ''),
            'email' => (string) ($data['email'] ?? ''),
            'angkatan' => $data['angkatan'] ?? null,
            'asal_instansi' => $data['asal_instansi'] ?? null,
            'role' => 'pemilih',
            'status_aktif' => (bool) ($data['status_aktif'] ?? true),
            'sudah_memilih' => false,
            'password' => $kodeAkses !== '' ? $kodeAkses : $this->kodeAksesAcak(),
            'email_verified_at' => now(),
        ]);

        return $this->toArray($user);
    }

    public function perbarui(int|string $id, array $data): ?array
    {
        $user = $this->pemilihQuery()->find($id);

        if (! $user) {
            return null;
        }

        $payload = [];

        foreach (['nim', 'nia_pbsb', 'email', 'angkatan', 'asal_instansi'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        if (array_key_exists('nama', $data)) {
            $payload['name'] = (string) $data['nama'];
        } elseif (array_key_exists('name', $data)) {
            $payload['name'] = (string) $data['name'];
        }

        if (array_key_exists('status_aktif', $data)) {
            $payload['status_aktif'] = (bool) $data['status_aktif'];
        }

        if (isset($data['kode_akses']) && trim((string) $data['kode_akses']) !== '') {
            $payload['password'] = trim((string) $data['kode_akses']);
        }

        $user->update($payload);

        return $this->toArray($user->fresh());
    }

    public function hapus(int|string $id): bool
    {
        $user = $this->pemilihQuery()->find($id);

        if (! $user) {
            return false;
        }

        return (bool) $user->delete();
    }

    private function pemilihQuery(): Builder
    {
        return User::query()->where('role', 'pemilih');
    }

    /**
     * Kode akses acak sebagai jaring pengaman bila admin tidak mengisi kode.
     * Tidak boleh ada kredensial bersama yang dapat ditebak.
     */
    private function kodeAksesAcak(): string
    {
        return Str::upper(Str::random(12));
    }

    private function findByIdentifier(string $identifier): ?User
    {
        $trimmed = trim($identifier);

        if ($trimmed === '') {
            return null;
        }

        return $this->pemilihQuery()
            ->where(function (Builder $query) use ($trimmed): void {
                $query->where('nim', $trimmed)
                    ->orWhere('nia_pbsb', $trimmed)
                    ->orWhere('email', $trimmed);
            })
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(User $user): array
    {
        return [
            'id' => $user->id,
            'nim' => (string) ($user->nim ?? ''),
            'nia_pbsb' => (string) ($user->nia_pbsb ?? ''),
            'nama' => (string) $user->name,
            'email' => (string) $user->email,
            'angkatan' => (string) ($user->angkatan ?? ''),
            'asal_instansi' => (string) ($user->asal_instansi ?? ''),
            'status_aktif' => (bool) $user->status_aktif,
            'sudah_memilih' => (bool) $user->sudah_memilih,
        ];
    }
}
