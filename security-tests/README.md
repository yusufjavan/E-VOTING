# Skrip Pengujian Keamanan E-Voting

> **Hanya untuk STAGING dan dengan izin tertulis.** Jangan jalankan ke produksi.

## 1. Persiapan

```bash
cd security-tests
python3 -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
```

Edit `config.py`:
- `BASE_URL`, path endpoint, dan nama field sesuai API Anda
- `TOKEN_JSON_KEY`: isi nama key token (JWT/Bearer), atau `None` bila pakai cookie session
- Siapkan akun uji: 1 akun `LOCK_TEST_USER` (boleh terkunci) dan **minimal 4 pemilih segar** (belum memilih) di `VOTERS`
- Bila ada CSRF token wajib, isi `EXTRA_HEADERS`

## 2. Urutan eksekusi

| Langkah | Perintah | Mencakup |
|---|---|---|
| 1 | `python 01_auth_tests.py` | Pesan error login, brute force, flag cookie, token acak, session fixation, logout, login ganda |
| 2 | `python 02_authz_tests.py` | Privilege escalation, IDOR, hasil sementara, mass assignment |
| 3 | `python 03_vote_integrity.py` | Double vote, race condition, replay, ubah suara, tampering parameter, CSRF |
| 4 | `python 03_vote_integrity.py --closed` | Vote di luar jadwal (jalankan saat voting ditutup/belum dibuka) |
| 5 | `./04_infra_checks.sh https://staging...` | Header, TLS, path sensitif, stack trace, CORS, port |

**Reset data staging sebelum tiap run 3** (pemilih harus belum memilih). Contoh (sesuaikan nama tabel):
```sql
DELETE FROM votes WHERE voter_id IN (SELECT id FROM users WHERE username LIKE 'uji_%');
UPDATE users SET has_voted = false WHERE username LIKE 'uji_%';
```

Arti hasil: **PASS** = aman, **FAIL** = temuan yang harus diperbaiki, **WARN** = perlu pengecekan manual (output sudah menyebut apa yang dicek). Exit code `1` bila ada FAIL, sehingga bisa dipasang di CI.

## 3. Verifikasi di database (tidak bisa dari luar)

**Rekonsiliasi hasil (1.B-8):**
```sql
SELECT (SELECT COUNT(*) FROM votes)                      AS total_suara,
       (SELECT COUNT(*) FROM users WHERE has_voted)      AS pemilih_sudah_memilih,
       (SELECT SUM(jumlah) FROM (SELECT COUNT(*) jumlah FROM votes GROUP BY candidate_id) x) AS total_hasil;
-- ketiganya harus sama
```

**Tidak ada suara ganda per pemilih** (setelah race test):
```sql
SELECT voter_id, COUNT(*) FROM votes GROUP BY voter_id HAVING COUNT(*) > 1;  -- harus 0 baris
```
Pengaman terbaik di level DB: `UNIQUE (voter_id)` pada tabel vote.

**Kerahasiaan suara (1.C):** cek skema tabel `votes`, apakah ada kolom yang menautkan ke identitas pemilih? Jika desain Anda memisahkan "daftar yang sudah memilih" dari "kotak suara", tabel suara tidak boleh memuat `user_id`. Cek juga log:
```bash
grep -rniE "candidate_id|vote" /var/log/<app>/ | grep -iE "user|nim|email" | head
# tidak boleh ada baris yang memuat identitas sekaligus pilihan
```

## 4. Scanner otomatis

**OWASP ZAP baseline (pasif, aman) dan full scan (aktif, staging saja):**
```bash
docker run --rm -v "$(pwd):/zap/wrk" -t ghcr.io/zaproxy/zaproxy:stable \
  zap-baseline.py -t https://staging-evoting.example.com -r zap-baseline.html

docker run --rm -v "$(pwd):/zap/wrk" -t ghcr.io/zaproxy/zaproxy:stable \
  zap-full-scan.py -t https://staging-evoting.example.com -r zap-full.html
```

**SQL Injection (sqlmap)** pada endpoint login dan vote:
```bash
pip install sqlmap
sqlmap -u "https://staging.../api/login" --data '{"username":"a","password":"b"}' \
  --method POST -H "Content-Type: application/json" --batch --level 2 --risk 1 --random-agent

# endpoint yang butuh login
sqlmap -u "https://staging.../api/vote" --data '{"candidate_id":1}' \
  -H "Content-Type: application/json" -H "Authorization: Bearer <TOKEN>" --batch --level 2 --risk 1
```

**TLS mendalam:**
```bash
docker run --rm -ti drwetter/testssl.sh https://staging-evoting.example.com
```
Atau gunakan https://www.ssllabs.com/ssltest/ (target minimal grade A).

**Nikto (misconfiguration umum):**
```bash
nikto -h https://staging-evoting.example.com -o nikto.txt
```

**Dependency / CVE:**
```bash
npm audit --production                      # Node.js
composer audit                              # PHP/Laravel
pip install pip-audit && pip-audit          # Python
docker run --rm -v "$(pwd):/src" aquasec/trivy fs /src   # semua + container
```

**Secret di repositori:**
```bash
docker run --rm -v "$(pwd):/repo" zricethezav/gitleaks:latest detect -s /repo -v
```

**XSS manual cepat:** masukkan `"><img src=x onerror=alert(1)>` ke setiap input yang tampil kembali (nama, pencarian, pesan error), lalu cek apakah script berjalan atau output di-escape.

## 5. Uji ketahanan sederhana (1.F)

Rate limiting dasar sudah dicek di `01_auth_tests.py`. Untuk uji flooding ringan:
```bash
# butuh: sudo apt install apache2-utils
ab -n 2000 -c 100 https://staging-evoting.example.com/        # harus mulai ada 429/503 terkontrol, bukan crash
```
Uji beban penuh dibahas di tahap performa (k6/JMeter).

## 6. Pelaporan temuan

Catat tiap FAIL dengan: langkah reproduksi, bukti (request/response), tingkat risiko (Kritis/Tinggi/Sedang/Rendah), dan rekomendasi. Prioritas perbaikan: integritas suara, kerahasiaan suara, lalu autentikasi. Setelah perbaikan, jalankan ulang seluruh skrip.
