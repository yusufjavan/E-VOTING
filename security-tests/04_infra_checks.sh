#!/usr/bin/env bash
# Uji cepat header, TLS, path sensitif, CORS, dan port (poin 1.D-1.F).
# Pakai: ./04_infra_checks.sh https://staging-evoting.example.com
set -u
TARGET="${1:?Pakai: $0 https://staging.example.com}"
HOST=$(echo "$TARGET" | sed -E 's#https?://([^/:]+).*#\1#')

echo "== Header keamanan =="
curl -sI "$TARGET" | grep -iE "strict-transport|content-security|x-frame|x-content-type|referrer-policy|permissions-policy|^server|x-powered-by" || echo "(tidak ada header keamanan terdeteksi)"
echo "Harus ada: Strict-Transport-Security, Content-Security-Policy, X-Content-Type-Options, X-Frame-Options. Tidak boleh bocor versi di Server/X-Powered-By."

echo; echo "== Redirect HTTP -> HTTPS =="
curl -sI "http://$HOST" | head -n 3

echo; echo "== Versi TLS (TLS 1.0/1.1 harus rejected) =="
for v in tls1 tls1_1 tls1_2 tls1_3; do
  if openssl s_client -connect "$HOST:443" -servername "$HOST" -"$v" </dev/null 2>/dev/null | grep -q "BEGIN CERTIFICATE"; then
    echo "$v: ACCEPTED"; else echo "$v: rejected"; fi
done

echo; echo "== Sertifikat =="
echo | openssl s_client -connect "$HOST:443" -servername "$HOST" 2>/dev/null | openssl x509 -noout -subject -issuer -dates

echo; echo "== Path sensitif (harus 401/403/404, bukan 200) =="
for p in .env .git/config .git/HEAD backup.sql dump.sql config.php phpinfo.php server-status actuator/env debug swagger.json api-docs storage/logs/laravel.log; do
  printf "%s /%s\n" "$(curl -s -o /dev/null -w '%{http_code}' "$TARGET/$p")" "$p"
done

echo; echo "== Kebocoran stack trace =="
curl -s "$TARGET/api/vote?x=%27" | head -c 400; echo

echo; echo "== CORS (tidak boleh memantulkan Origin asing dengan credentials) =="
curl -sI -H "Origin: https://evil.example" "$TARGET/api/me" | grep -i "access-control" || echo "(tidak ada header CORS)"

echo; echo "== Port terbuka (hanya 80/443 yang seharusnya) =="
if command -v nmap >/dev/null; then nmap -sV -T3 --top-ports 1000 "$HOST"; else echo "nmap belum terpasang: sudo apt install nmap"; fi
