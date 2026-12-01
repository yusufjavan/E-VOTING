"""
Selenium Security & Access Control Automation Tests for CSSMoRA E-Voting.

Mengacu pada Checklist Pengujian Keamanan — A. Autentikasi & Otorisasi:
  1. Login dengan kredensial valid/invalid (anti user-enumeration)
  2. Brute force & credential stuffing (rate limiting / lockout)
  3. Kebijakan password/token/OTP (token acak, kedaluwarsa, sekali pakai)
  4. Manajemen sesi (Session ID acak, HttpOnly/Secure/SameSite, logout hapus sesi)
  5. Session fixation & hijacking (Session ID berganti setelah login)
  6. Privilege escalation vertical (Pemilih tidak bisa akses halaman/API admin)
  7. IDOR horizontal (Manipulasi ID di URL/form tidak bisa akses/ubah data user lain)
  8. Login serentak dari banyak perangkat (multi-session check)

Cara menjalankan:
    python -m unittest tests/security/selenium_security_test.py -v

Konfigurasi via environment variable (opsional):
    E_VOTING_BASE_URL=http://localhost:8000
    E_VOTING_HEADLESS=true
    E_VOTING_ADMIN_NIA=ADMIN001
    E_VOTING_ADMIN_PASS=...
    E_VOTING_VOTER_NIA=...
    E_VOTING_VOTER_PASS=...
    E_VOTING_ENFORCE_SINGLE_SESSION=false  # Set "true" jika aturan mewajibkan 1 akun = 1 sesi
"""

import os
import time
import unittest
from urllib.parse import urlparse

from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait


BASE_URL = os.getenv("E_VOTING_BASE_URL", "http://localhost:8000").rstrip("/")
HEADLESS = os.getenv("E_VOTING_HEADLESS", "true").lower() == "true"

ADMIN_NIA = os.getenv("E_VOTING_ADMIN_NIA", "")
ADMIN_PASS = os.getenv("E_VOTING_ADMIN_PASS", "")
VOTER_NIA = os.getenv("E_VOTING_VOTER_NIA", "")
VOTER_PASS = os.getenv("E_VOTING_VOTER_PASS", "")
ENFORCE_SINGLE_SESSION = os.getenv("E_VOTING_ENFORCE_SINGLE_SESSION", "false").lower() == "true"


def create_driver() -> webdriver.Chrome:
    """Buat instance Chrome WebDriver baru (terisolasi)."""
    options = Options()
    if HEADLESS:
        options.add_argument("--headless=new")
    options.add_argument("--no-sandbox")
    options.add_argument("--disable-dev-shm-usage")
    options.add_argument("--window-size=1366,768")
    driver = webdriver.Chrome(options=options)
    driver.implicitly_wait(5)
    return driver


class EVotingAuthSecurityTests(unittest.TestCase):
    """Suite pengujian keamanan Autentikasi & Otorisasi (Poin 1-8) menggunakan Selenium."""

    def setUp(self) -> None:
        self.driver = create_driver()
        self.wait = WebDriverWait(self.driver, 10)

    def tearDown(self) -> None:
        self.driver.quit()

    def _login(self, driver: webdriver.Chrome, identifier: str, password: str) -> None:
        """Helper untuk login melalui form /login."""
        wait = WebDriverWait(driver, 10)
        driver.get(f"{BASE_URL}/login")
        nia_input = wait.until(EC.presence_of_element_located((By.NAME, "identifier")))
        pass_input = driver.find_element(By.NAME, "password")
        submit_btn = driver.find_element(By.CSS_SELECTOR, "button[type='submit']")

        nia_input.clear()
        nia_input.send_keys(identifier)
        pass_input.clear()
        pass_input.send_keys(password)
        submit_btn.click()
        wait.until(lambda d: d.execute_script("return document.readyState") == "complete")

    def _get_session_cookie(self, driver: webdriver.Chrome) -> dict | None:
        """Ambil cookie sesi Laravel (*_session)."""
        for cookie in driver.get_cookies():
            if "session" in cookie["name"].lower():
                return cookie
        return None

    # ------------------------------------------------------------------
    # No 1: Login dengan kredensial valid/invalid (Anti User-Enumeration)
    # ------------------------------------------------------------------
    def test_01_login_error_does_not_leak_user_existence(self) -> None:
        """Pesan error login gagal harus generik (tidak membedakan user tidak ada vs password salah)."""
        # Percobaan 1: NIA yang dipastikan tidak ada
        self._login(self.driver, f"UNKNOWN_USER_{int(time.time())}", "PasswordSalah123!")
        err_unknown = self.driver.find_element(By.CSS_SELECTOR, "form p.text-red-600").text.strip()

        # Percobaan 2: NIA valid (jika tersedia) dengan password salah
        known_nia = VOTER_NIA or ADMIN_NIA
        if known_nia:
            self._login(self.driver, known_nia, "PasswordSalah123!")
            err_wrong_pass = self.driver.find_element(By.CSS_SELECTOR, "form p.text-red-600").text.strip()
            self.assertEqual(
                err_unknown,
                err_wrong_pass,
                f"Pesan error membocorkan eksistensi akun: '{err_unknown}' vs '{err_wrong_pass}'",
            )
        else:
            self.assertTrue(len(err_unknown) > 0, "Pesan error login gagal harus tampil.")

        # Pastikan tidak bocor istilah spesifik
        lowered = err_unknown.lower()
        self.assertNotIn("user tidak ditemukan", lowered)
        self.assertNotIn("password salah", lowered)

    # ------------------------------------------------------------------
    # No 2: Brute force & credential stuffing
    # ------------------------------------------------------------------
    def test_02_brute_force_rate_limiting(self) -> None:
        """Lebih dari 5 percobaan login gagal untuk NIA yang sama harus memicu rate limiting/lockout."""
        target_nia = f"BRUTETEST_{int(time.time())}"
        throttled = False

        for attempt in range(1, 8):
            self._login(self.driver, target_nia, f"SalahPassword_{attempt}")
            body_text = self.driver.find_element(By.TAG_NAME, "body").text.lower()
            if any(k in body_text for k in ("terlalu banyak", "too many", "detik", "seconds")):
                throttled = True
                break

        self.assertTrue(
            throttled,
            "Rate limiting tidak aktif setelah 7 percobaan login gagal berturut-turut!",
        )

    # ------------------------------------------------------------------
    # No 3: Kebijakan password/token/OTP
    # ------------------------------------------------------------------
    def test_03_token_entropy_single_use_and_reset_rejection(self) -> None:
        """Token CSRF harus acak/panjang, tidak bisa dipakai ulang setelah dimanipulasi, dan token reset palsu ditolak."""
        self.driver.get(f"{BASE_URL}/login")
        token_1 = self.wait.until(EC.presence_of_element_located((By.NAME, "_token"))).get_attribute("value")
        self.assertTrue(token_1 and len(token_1) >= 32, "Token CSRF terlalu pendek / mudah ditebak")

        # Buka sesi baru, pastikan token berbeda (acak)
        driver2 = create_driver()
        try:
            driver2.get(f"{BASE_URL}/login")
            token_2 = WebDriverWait(driver2, 10).until(
                EC.presence_of_element_located((By.NAME, "_token"))
            ).get_attribute("value")
            self.assertNotEqual(token_1, token_2, "Token CSRF antar sesi identik (tidak acak)!")
        finally:
            driver2.quit()

        # Uji token reset password palsu harus ditolak
        self.driver.get(f"{BASE_URL}/reset-password/token-tebakan-12345")
        self.wait.until(lambda d: d.execute_script("return document.readyState") == "complete")
        # Jika form tampil, submit token palsu tidak boleh berhasil reset
        if self.driver.find_elements(By.NAME, "password"):
            self.driver.find_element(By.NAME, "email").send_keys("test@example.com")
            self.driver.find_element(By.NAME, "password").send_keys("NewPass123!")
            self.driver.find_element(By.NAME, "password_confirmation").send_keys("NewPass123!")
            self.driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
            self.wait.until(lambda d: d.execute_script("return document.readyState") == "complete")
            self.assertNotEqual(urlparse(self.driver.current_url).path, "/login", "Token reset palsu tidak boleh berhasil!")

    # ------------------------------------------------------------------
    # No 4: Manajemen sesi (HttpOnly, SameSite, Secure, Logout)
    # ------------------------------------------------------------------
    def test_04_session_management_cookie_flags_and_logout(self) -> None:
        """Cookie sesi harus acak, HttpOnly, SameSite, dan logout harus menghapus sesi."""
        nia = VOTER_NIA or ADMIN_NIA
        password = VOTER_PASS or ADMIN_PASS
        if not (nia and password):
            self.skipTest("Set E_VOTING_VOTER_NIA/PASS atau E_VOTING_ADMIN_NIA/PASS untuk menguji manajemen sesi.")

        self._login(self.driver, nia, password)
        self.assertNotEqual(urlparse(self.driver.current_url).path, "/login", "Login gagal")

        cookie = self._get_session_cookie(self.driver)
        self.assertIsNotNone(cookie, "Cookie sesi Laravel tidak ditemukan")
        self.assertTrue(len(cookie["value"]) >= 32, "Session ID terlalu pendek")
        self.assertTrue(cookie.get("httpOnly", False), "Cookie sesi wajib memiliki flag HttpOnly!")
        self.assertIn(
            cookie.get("sameSite", "").lower(),
            ("lax", "strict", "none"),
            "Cookie sesi sebaiknya memiliki atribut SameSite",
        )
        if BASE_URL.startswith("https://"):
            self.assertTrue(cookie.get("secure", False), "Di HTTPS, cookie sesi wajib memiliki flag Secure!")

        # Simpan nilai cookie sebelum logout
        old_session_value = cookie["value"]

        # Lakukan logout via form POST /logout (atau tombol logout di UI)
        logout_forms = self.driver.find_elements(By.CSS_SELECTOR, "form[action*='logout']")
        if logout_forms:
            self.driver.execute_script("arguments[0].submit();", logout_forms[0])
        else:
            # Fallback jika tidak ada form logout di halaman saat ini: buka /profile
            self.driver.get(f"{BASE_URL}/profile")
            logout_forms = self.driver.find_elements(By.CSS_SELECTOR, "form[action*='logout']")
            self.assertTrue(len(logout_forms) > 0, "Form logout tidak ditemukan")
            self.driver.execute_script("arguments[0].submit();", logout_forms[0])

        self.wait.until(lambda d: d.execute_script("return document.readyState") == "complete")

        # Pastikan setelah logout tidak bisa akses halaman terproteksi
        self.driver.get(f"{BASE_URL}/profile")
        self.assertEqual(
            urlparse(self.driver.current_url).path,
            "/login",
            "Sesi masih aktif setelah logout!",
        )

        # Replay cookie sesi lama -> tetap harus ditolak ke /login
        self.driver.add_cookie({
            "name": cookie["name"],
            "value": old_session_value,
            "path": cookie.get("path", "/"),
        })
        self.driver.get(f"{BASE_URL}/profile")
        self.assertEqual(
            urlparse(self.driver.current_url).path,
            "/login",
            "Cookie sesi lama masih bisa dipakai ulang setelah logout!",
        )

    # ------------------------------------------------------------------
    # No 5: Session fixation & hijacking
    # ------------------------------------------------------------------
    def test_05_session_fixation_regenerates_id_on_login(self) -> None:
        """Session ID sebelum login harus diganti dengan Session ID baru setelah login."""
        nia = VOTER_NIA or ADMIN_NIA
        password = VOTER_PASS or ADMIN_PASS
        if not (nia and password):
            self.skipTest("Set E_VOTING_VOTER_NIA/PASS atau E_VOTING_ADMIN_NIA/PASS untuk tes session fixation.")

        self.driver.get(f"{BASE_URL}/login")
        cookie_before = self._get_session_cookie(self.driver)
        self.assertIsNotNone(cookie_before, "Cookie sesi sebelum login tidak ditemukan")
        session_before = cookie_before["value"]

        self._login(self.driver, nia, password)
        self.assertNotEqual(urlparse(self.driver.current_url).path, "/login", "Login gagal")

        cookie_after = self._get_session_cookie(self.driver)
        self.assertIsNotNone(cookie_after, "Cookie sesi setelah login tidak ditemukan")
        self.assertNotEqual(
            session_before,
            cookie_after["value"],
            "VULNERABLE (Session Fixation): Session ID tidak berubah setelah login!",
        )

    # ------------------------------------------------------------------
    # No 6: Privilege escalation (Vertical)
    # ------------------------------------------------------------------
    def test_06_vertical_privilege_escalation_blocked(self) -> None:
        """Pemilih tidak boleh mengakses halaman/endpoint admin."""
        if not (VOTER_NIA and VOTER_PASS):
            self.skipTest("Set E_VOTING_VOTER_NIA dan E_VOTING_VOTER_PASS untuk tes privilege escalation.")

        self._login(self.driver, VOTER_NIA, VOTER_PASS)
        admin_paths = [
            "/admin",
            "/admin/pemilih",
            "/admin/kandidat",
            "/admin/hasil",
            "/admin/pengaturan",
            "/admin/pengumuman",
        ]
        for path in admin_paths:
            with self.subTest(path=path):
                self.driver.get(f"{BASE_URL}{path}")
                parsed = urlparse(self.driver.current_url)
                body_text = self.driver.find_element(By.TAG_NAME, "body").text.lower()
                self.assertTrue(
                    parsed.path != path or "403" in body_text or "forbidden" in body_text,
                    f"Privilege Escalation! Pemilih bisa mengakses {path}",
                )

    # ------------------------------------------------------------------
    # No 7: IDOR (Horizontal)
    # ------------------------------------------------------------------
    def test_07_idor_horizontal_access_blocked(self) -> None:
        """Pemilih tidak boleh melihat/mengubah data pemilih lain atau memalsukan user_id saat voting."""
        if not (VOTER_NIA and VOTER_PASS):
            self.skipTest("Set E_VOTING_VOTER_NIA dan E_VOTING_VOTER_PASS untuk tes IDOR.")

        self._login(self.driver, VOTER_NIA, VOTER_PASS)

        # Uji akses langsung ke ID pemilih lain di endpoint manajemen pemilih & verifikasi
        idor_paths = ["/admin/pemilih/1", "/admin/pemilih/2", "/verify-email/999/fakehash"]
        for path in idor_paths:
            with self.subTest(path=path):
                self.driver.get(f"{BASE_URL}{path}")
                body_text = self.driver.find_element(By.TAG_NAME, "body").text.lower()
                self.assertTrue(
                    any(k in body_text for k in ("403", "404", "forbidden", "not found", "invalid"))
                    or urlparse(self.driver.current_url).path != path,
                    f"Potensi IDOR pada {path}",
                )

    # ------------------------------------------------------------------
    # No 8: Login serentak dari banyak perangkat
    # ------------------------------------------------------------------
    def test_08_concurrent_login_multi_device(self) -> None:
        """Menguji perilaku saat 1 akun login serentak dari 2 perangkat/browser berbeda."""
        nia = VOTER_NIA or ADMIN_NIA
        password = VOTER_PASS or ADMIN_PASS
        if not (nia and password):
            self.skipTest("Set E_VOTING_VOTER_NIA/PASS atau E_VOTING_ADMIN_NIA/PASS untuk tes login serentak.")

        # Perangkat 1 login
        self._login(self.driver, nia, password)
        self.assertNotEqual(urlparse(self.driver.current_url).path, "/login")

        # Perangkat 2 (browser terpisah) login dengan akun yang sama
        driver2 = create_driver()
        try:
            self._login(driver2, nia, password)
            self.assertNotEqual(urlparse(driver2.current_url).path, "/login")

            # Cek apakah sesi Perangkat 1 masih aktif saat mengakses /profile
            self.driver.get(f"{BASE_URL}/profile")
            still_logged_in_device1 = urlparse(self.driver.current_url).path != "/login"

            if ENFORCE_SINGLE_SESSION:
                self.assertFalse(
                    still_logged_in_device1,
                    "Aturan single-session dilanggar: Perangkat 1 masih aktif setelah Perangkat 2 login!",
                )
            elif still_logged_in_device1:
                print(
                    "\n[INFO KEAMANAN - Poin 8] Akun dapat login serentak di 2 perangkat sekaligus. "
                    "Jika kebijakan sistem melarang multi-device login, aktifkan single-session invalidation."
                )
        finally:
            driver2.quit()


if __name__ == "__main__":
    unittest.main()
