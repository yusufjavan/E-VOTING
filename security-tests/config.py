"""
Konfigurasi pengujian keamanan E-Voting (CSSMoRA Laravel).
HANYA jalankan di lingkungan LOKAL / STAGING dengan izin tertulis.
Dapat di-override melalui environment variable (BASE_URL, LOCK_USER, VOTER1_USER, dst.).
"""
import os

BASE_URL = os.getenv("BASE_URL", "http://localhost:8000").rstrip("/")
VERIFY_TLS = os.getenv("VERIFY_TLS", "false").lower() == "true"

# ---- Endpoint Laravel E-Voting ----
LOGIN_PATH = "/login"
LOGOUT_PATH = "/logout"
VOTE_PATH = "/pilih"
RESULTS_PATH = "/admin/hasil"
ME_PATH = "/profile"
USER_DETAIL_PATH = "/admin/pemilih/{id}"
ADMIN_PATHS = [
    "/admin",
    "/admin/pemilih",
    "/admin/hasil",
    "/admin/kandidat",
    "/admin/pengaturan",
]

# ---- Format request (Laravel Web Form + Cookie Session + CSRF) ----
LOGIN_AS_JSON = False
USERNAME_FIELD = "identifier"
PASSWORD_FIELD = "password"
CANDIDATE_FIELD = "candidate_id"
TOKEN_JSON_KEY = None
EXTRA_HEADERS = {}
VALID_CANDIDATE_ID = int(os.getenv("VALID_CANDIDATE_ID", "1"))
SUCCESS_CODES = (200, 201, 302)

# ---- Akun uji ----
# Akun untuk uji enumerasi & brute force (boleh terkena rate limit sementara)
LOCK_TEST_USER = {
    "username": os.getenv("LOCK_USER", "uji_lock"),
    "password": os.getenv("LOCK_PASS", "Password-Benar-1"),
}

# Minimal 4 pemilih SEGAR (belum memilih). Tiap skrip/skenario di 03_vote_integrity memakai akun berbeda.
VOTERS = [
    {"username": os.getenv("VOTER1_USER", "uji_pemilih1"), "password": os.getenv("VOTER1_PASS", "ganti-ini")},
    {"username": os.getenv("VOTER2_USER", "uji_pemilih2"), "password": os.getenv("VOTER2_PASS", "ganti-ini")},
    {"username": os.getenv("VOTER3_USER", "uji_pemilih3"), "password": os.getenv("VOTER3_PASS", "ganti-ini")},
    {"username": os.getenv("VOTER4_USER", "uji_pemilih4"), "password": os.getenv("VOTER4_PASS", "ganti-ini")},
]

# ID user lain (selain milik VOTERS[0]) untuk uji IDOR
OTHER_USER_ID = os.getenv("OTHER_USER_ID", "2")
