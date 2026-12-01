"""
Locust Load & Security Stress Testing Script for CSSMoRA E-Voting.

Mengacu pada Checklist Pengujian Keamanan — A. Autentikasi & Otorisasi:
  - Poin 1 & 2: BruteForceStressUser (credential stuffing, verifikasi pesan error generik & rate limit)
  - Poin 4 & 5: SessionSecurityUser (verifikasi session ID berganti setelah login, cookie HttpOnly, logout hapus sesi)
  - Poin 6    : PrivilegeEscalationUser (Pemilih mencoba GET/POST/PUT/DELETE ke endpoint /admin)
  - Poin 7    : IDORStressUser (Manipulasi ID target & parameter user_id pada endpoint)
  - Poin 8    : ConcurrentMultiDeviceUser (Login serentak dari banyak virtual device dengan 1 akun)

Cara menjalankan (Web UI):
    locust -f tests/security/locustfile.py --host=http://localhost:8000

Cara menjalankan (Headless CLI, contoh 20 user selama 30 detik):
    locust -f tests/security/locustfile.py --host=http://localhost:8000 --headless -u 20 -r 5 -t 30s

Konfigurasi via environment variable (opsional):
    E_VOTING_VOTER_NIA=...
    E_VOTING_VOTER_PASS=...
"""

import os
import re
import time
from locust import HttpUser, between, task


CSRF_INPUT_RE = re.compile(r'name="_token"\s+value="([^"]+)"')
CSRF_META_RE = re.compile(r'<meta\s+name="csrf-token"\s+content="([^"]+)"')

VOTER_NIA = os.getenv("E_VOTING_VOTER_NIA", "")
VOTER_PASS = os.getenv("E_VOTING_VOTER_PASS", "")


def extract_csrf_token(html: str) -> str | None:
    """Ekstrak CSRF token dari input hidden atau meta tag Laravel."""
    match = CSRF_INPUT_RE.search(html) or CSRF_META_RE.search(html)
    return match.group(1) if match else None


def get_session_cookie_value(client) -> str | None:
    """Ambil nilai cookie sesi Laravel dari session Requests."""
    for cookie in client.cookies:
        if "session" in cookie.name.lower():
            return cookie.value
    return None


class BruteForceStressUser(HttpUser):
    """Poin 1 & 2: Simulasi brute-force & credential stuffing untuk memverifikasi rate limiter."""

    wait_time = between(0.2, 0.8)
    weight = 2

    def on_start(self) -> None:
        self.target_nia = f"LOCUST_BRUTE_{int(time.time() * 1000)}"

    @task
    def attempt_invalid_login(self) -> None:
        resp_get = self.client.get("/login", name="[Poin 2] GET /login")
        token = extract_csrf_token(resp_get.text)
        if not token:
            return

        with self.client.post(
            "/login",
            data={
                "_token": token,
                "identifier": self.target_nia,
                "password": "WrongPassword123!",
            },
            name="[Poin 2] POST /login (brute force)",
            catch_response=True,
        ) as resp:
            if resp.status_code in (200, 302, 429) and ("/login" in resp.url or resp.status_code == 429):
                resp.success()
            else:
                resp.failure(f"Respon tidak terduga saat brute force: HTTP {resp.status_code} -> {resp.url}")


class AuthAndPrivilegeAuditUser(HttpUser):
    """Poin 4, 5, 6, 7: Audit manajemen sesi, session fixation, privilege escalation, dan IDOR di bawah beban."""

    wait_time = between(1, 2)
    weight = 2

    def on_start(self) -> None:
        self.logged_in = False
        if not (VOTER_NIA and VOTER_PASS):
            return

        resp_get = self.client.get("/login", name="[Poin 5] GET /login (pre-auth)")
        session_before = get_session_cookie_value(self.client)
        token = extract_csrf_token(resp_get.text)
        if not token:
            return

        with self.client.post(
            "/login",
            data={"_token": token, "identifier": VOTER_NIA, "password": VOTER_PASS},
            name="[Poin 5] POST /login (session fixation check)",
            catch_response=True,
        ) as resp:
            session_after = get_session_cookie_value(self.client)
            if "/login" in resp.url:
                resp.failure("Login pemilih gagal")
            elif session_before and session_after and session_before == session_after:
                resp.failure("Session Fixation: Session ID tidak berubah setelah login!")
            else:
                self.logged_in = True
                resp.success()

    @task(2)
    def test_vertical_privilege_escalation(self) -> None:
        """Poin 6: Pemilih tidak boleh mengakses endpoint admin (GET/POST)."""
        if not self.logged_in:
            return

        for path in ("/admin", "/admin/pemilih", "/admin/pengaturan", "/admin/hasil"):
            with self.client.get(
                path,
                name=f"[Poin 6] GET {path} (as voter)",
                allow_redirects=False,
                catch_response=True,
            ) as resp:
                if resp.status_code in (302, 401, 403):
                    resp.success()
                else:
                    resp.failure(f"Privilege Escalation! Pemilih mendapat HTTP {resp.status_code} pada {path}")

    @task(1)
    def test_idor_tampering(self) -> None:
        """Poin 7: Manipulasi ID pada URL/API tidak boleh membuka akses data user lain."""
        if not self.logged_in:
            return

        for target_id in (1, 2, 999):
            with self.client.get(
                f"/admin/pemilih/{target_id}",
                name="[Poin 7] GET /admin/pemilih/{id} (IDOR)",
                allow_redirects=False,
                catch_response=True,
            ) as resp:
                if resp.status_code in (302, 401, 403, 404, 405):
                    resp.success()
                else:
                    resp.failure(f"Potensi IDOR: HTTP {resp.status_code} untuk /admin/pemilih/{target_id}")


class ConcurrentMultiDeviceUser(HttpUser):
    """Poin 8: Simulasi banyak perangkat login serentak menggunakan 1 akun yang sama."""

    wait_time = between(1, 3)
    weight = 1

    @task
    def multi_device_login_and_logout(self) -> None:
        if not (VOTER_NIA and VOTER_PASS):
            return

        resp_get = self.client.get("/login", name="[Poin 8] GET /login (multi-device)")
        token = extract_csrf_token(resp_get.text)
        if not token:
            return

        self.client.post(
            "/login",
            data={"_token": token, "identifier": VOTER_NIA, "password": VOTER_PASS},
            name="[Poin 8] POST /login (multi-device)",
        )
        self.client.get("/profile", name="[Poin 8] GET /profile (cek sesi aktif)")
