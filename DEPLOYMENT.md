# Panduan Deploy — CSSMoRA E-Voting

Sistem di-kemas sebagai satu image Docker (PHP-FPM + nginx) dengan database MySQL,
dijalankan via `docker-compose`. Dokumen ini mencakup langkah deploy end-to-end dan
checklist kesiapan produksi.

## Ringkasan arsitektur

```
Internet ──TLS──> Reverse proxy (nginx/Caddy/Traefik) ──> container app (nginx+php-fpm) ──> MySQL
                                                                                       └──> volume storage (foto kandidat)
```

- **app**: image dari `Dockerfile` (multi-stage: build Vite → composer `--no-dev` → runtime).
  Entrypoint otomatis menjalankan `migrate --force`, `storage:link`, dan cache config/route/view.
- **db**: MySQL 8, data persisten di volume `db_data`.
- **Sesi, cache, lock "satu suara", dan queue** disimpan di database → aman lintas replika.

## Langkah deploy

1. **Siapkan server** (mis. VPS/▒server sewaan) dengan Docker + Docker Compose plugin.

2. **Buat file environment produksi**:
   ```sh
   cp .env.docker.example .env.docker
   ```
   Lalu isi `.env.docker`:
   - `APP_KEY` — buat dengan: `docker compose run --rm app php artisan key:generate --show`
   - `APP_URL` — domain publik (https)
   - `DB_PASSWORD`, `DB_ROOT_PASSWORD` — password kuat & unik
   - Kredensial `MAIL_*` dari penyedia SMTP (untuk reset password / tautan aktivasi)

3. **Jalankan** (gunakan `--env-file` agar interpolasi `${...}` di compose terbaca):
   ```sh
   docker compose --env-file .env.docker up -d --build
   ```
   > Catatan: `--env-file .env.docker` wajib. Tanpa itu, `${DB_PASSWORD}` pada service
   > `db` jatuh ke nilai default dan kredensial MySQL tidak akan cocok dengan app.

4. **Impor data pemilih** (dari daftar panitia). Tambahkan lewat panel admin
   `Manajemen Pemilih`, atau buat seeder/command impor khusus. Pemilih tanpa kode akses
   mendapat kode acak yang ditampilkan sekali ke admin.

5. **Pasang TLS/HTTPS** di reverse proxy di depan port app (`${APP_PORT:-8080}`).
   HTTPS wajib (PRD §8); di `APP_ENV=production` aplikasi otomatis memaksa skema https
   dan cookie sesi `Secure`.

### Perintah operasional

```sh
docker compose --env-file .env.docker logs -f app     # lihat log
docker compose --env-file .env.docker exec app php artisan migrate --force
docker compose --env-file .env.docker down            # stop (data tetap)
docker compose --env-file .env.docker down -v         # stop + HAPUS data (hati-hati)
```

## CI/CD (GitHub Actions)

- `.github/workflows/ci.yml` — di setiap push/PR ke `main`: cek gaya (Pint) + jalankan 81 test.
- `.github/workflows/docker-image.yml` — di push ke `main`/tag `v*`: build & push image ke
  GHCR (`ghcr.io/<owner>/<repo>`). Deploy di server: `docker compose pull && up -d`.

## Kapasitas & uji beban (VPS 2 vCPU / 8 GB)

Konfigurasi default disetel untuk VPS **2 vCPU / 8 GB RAM** (app + MySQL satu mesin):
PHP-FPM `pm.max_children=24` (`docker/www.conf`), MySQL `innodb_buffer_pool_size=2G`
dengan durabilitas penuh (`innodb_flush_log_at_trx_commit=1`, `docker/mysql.cnf`).

Hasil uji beban ekstrem pada box yang dibatasi menyerupai VPS tersebut (dataset **5.000 pemilih**):

| Skenario | Hasil |
|---|---|
| Baca `/daftar-kandidat`, 5.000 req, konkurensi 50 | 5000/5000 OK, 0 error, ~181 req/s, p95 491 ms, p99 667 ms |
| Baca `/daftar-kandidat`, 5.000 req, konkurensi 100 | 5000/5000 OK, 0 error, ~221 req/s, p99 635 ms |
| **Tulis** 5.000 suara nyata (lock + transaksi + insert) | 5000/5000 OK, 0 error, ~270 suara/detik, **rekonsiliasi 100%** (suara = pemilih sudah memilih) |
| RAM puncak | app ~1.4 GB (24 worker) + MySQL ~2 GB buffer → aman di 8 GB |

Artinya: bahkan jika seluruh 5.000 pemilih membuka halaman di menit yang sama (~83 req/s)
atau memilih serentak (~83 suara/detik dibutuhkan), kapasitas jauh di atasnya. Pada praktiknya
voting tersebar berjam-jam, sehingga VPS 2 vCPU / 8 GB sangat memadai.

Reproduksi (mensimulasikan batas 2 vCPU / ~8 GB lewat `docker-compose.vpssim.yml`):
```sh
docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.vpssim.yml up -d
# alat uji: hey (via container), contoh:
docker run --rm --network e-voting_default williamyeh/hey -n 5000 -c 100 http://app/daftar-kandidat
```
> Catatan: angka di atas diukur pada Docker Desktop (macOS) yang dibatasi 1.5 vCPU untuk app;
> VPS Ubuntu 2 vCPU dengan core relatif setara atau lebih baik. Jalankan ulang uji di server
> sebenarnya sebelum hari-H untuk angka final.

## Checklist kesiapan produksi

Sudah dipenuhi oleh kode/konfigurasi ini:

- [x] Voting wajib login; tidak ada lagi fallback "demo voter" (akar bypass otorisasi).
- [x] Satu pemilih satu suara — lock atomik + update bersyarat (`where sudah_memilih=false`).
- [x] Suara anonim — tabel `suara` hanya UUID + kandidat_id, tanpa relasi pemilih, tanpa timestamp.
- [x] Tanpa waktu pencoblosan per akun (kolom `waktu_memilih` dihapus) — PRD §8.
- [x] Tidak ada kredensial bersama; kode akses pemilih acak bila kosong.
- [x] HTTPS dipaksa di produksi + cookie sesi `Secure` + sesi dienkripsi.
- [x] Header keamanan (X-Frame-Options DENY, nosniff, Referrer-Policy, Permissions-Policy).
- [x] Rate limit: login (5/mnt), voting (10/mnt), register (10/mnt), lupa-password (6/mnt).
- [x] `APP_DEBUG=false`, token server/PHP disembunyikan.
- [x] Image terverifikasi: build sukses, `/up` 200, `/pilih` anonim → redirect login.

Masih perlu dikerjakan oleh tim sebelum hari-H:

- [ ] **Alur aktivasi akun via email sekali pakai** (PRD §6.2) belum dibangun — saat ini
      login NIA + password/kode akses. Perlu integrasi email massal + token aktivasi.
- [ ] **Impor massal ~2.553 pemilih** (command/seeder dari CSV panitia).
- [x] **Uji beban** 5.000 pemilih — lihat bagian "Kapasitas & uji beban" (lulus pada simulasi
      2 vCPU/8 GB). Disarankan jalankan ulang di VPS sebenarnya sebelum 1 Desember.
- [ ] **Backup terjadwal** volume MySQL + uji restore.
- [ ] Sediakan sertifikat TLS di reverse proxy dan arahkan domain `APP_URL`.
```
