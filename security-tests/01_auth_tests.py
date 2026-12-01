"""
Uji Autentikasi & Sesi (poin 1.A: 1-5, 8) untuk Laravel E-Voting.
Jalankan: python 01_auth_tests.py
"""
import re
import time
import config
from common import *

ERR_MSG_RE = re.compile(r'<p class="mt-1 text-xs text-red-600">(.*?)</p>', re.S)


def _extract_login_error(html):
    m = ERR_MSG_RE.search(html or "")
    return m.group(1).strip() if m else ""


def test_user_enumeration():
    _, r1 = login({"username": "tidak_ada_" + str(time.time()), "password": "x"})
    _, r2 = login({"username": config.LOCK_TEST_USER["username"], "password": "salah-banget"})
    e1, e2 = _extract_login_error(r1.text), _extract_login_error(r2.text)
    same = r1.status_code == r2.status_code and e1 == e2 and len(e1) > 0
    report(
        "Pesan error login seragam (user ada vs tidak ada)",
        same,
        f"status {r1.status_code} vs {r2.status_code}; pesan: '{e1}' vs '{e2}'",
    )


def test_brute_force():
    codes, blocked = [], False
    target = f"brute_{int(time.time())}"
    for i in range(10):
        _, r = login({"username": target, "password": f"salah{i}"})
        codes.append(r.status_code)
        low = r.text.lower()
        if r.status_code in (423, 429) or any(
            k in low for k in ("terlalu banyak", "too many", "captcha", "terkunci")
        ):
            blocked = True
            break
    report(
        "Rate limit / lockout setelah banyak login gagal",
        blocked,
        f"{len(codes)} percobaan, kode terakhir {codes[-1]}",
    )


def test_cookie_flags():
    s, r = login(config.VOTERS[0])
    # Ambil Set-Cookie dari history redirect login maupun respons akhir
    all_resps = list(r.history) + [r]
    cookies = []
    for resp in all_resps:
        if hasattr(resp.raw.headers, "getlist"):
            cookies.extend(resp.raw.headers.getlist("Set-Cookie"))
    if not cookies:
        report("Flag cookie sesi", True, "tidak ada Set-Cookie baru terdeteksi", warn=True)
        return
    checked = set()
    for c in cookies:
        cname = c.split("=")[0].strip()
        if cname in checked:
            continue
        checked.add(cname)
        low = c.lower()
        missing = [f for f in ("httponly", "samesite") if f not in low]
        if config.BASE_URL.startswith("https://") and "secure" not in low:
            missing.append("secure")
        report(
            f"Flag cookie '{cname}'",
            not missing,
            f"kurang: {missing}" if missing else "lengkap",
        )


def test_token_randomness():
    toks = []
    for _ in range(5):
        s, _ = login(config.VOTERS[0])
        t = "; ".join(f"{k}={v}" for k, v in s.cookies.items())
        toks.append(t)
    uniq = len(set(toks)) == len(toks)
    report(
        "Token/session unik tiap login",
        uniq,
        f"panjang rata-rata {sum(map(len, toks)) // len(toks)} karakter",
    )


def test_session_fixation():
    s = new_session()
    s.get(url(config.LOGIN_PATH), timeout=15)
    before = dict(s.cookies)
    login(config.VOTERS[0], session=s)
    after = dict(s.cookies)
    if not before:
        report("Session fixation", True, "tidak ada cookie sebelum login", warn=True)
        return
    changed = any(before.get(k) != after.get(k) for k in before)
    report("Session ID berganti setelah login", changed)


def test_logout_invalidates():
    s, _ = login(config.VOTERS[0])
    old = clone_session(s)
    tok = getattr(s, "_last_csrf", None) or refresh_csrf(s, config.ME_PATH)
    s.post(url(config.LOGOUT_PATH), data={"_token": tok}, timeout=15)
    r = old.get(url(config.ME_PATH), allow_redirects=False, timeout=15)
    rejected = r.status_code in (302, 401, 403)
    report("Token/session lama ditolak setelah logout", rejected, f"status {r.status_code}")


def test_unauth_access():
    r = new_session().get(url(config.ME_PATH), allow_redirects=False, timeout=15)
    rejected = r.status_code in (302, 401, 403)
    report("Endpoint terproteksi menolak akses tanpa login", rejected, f"status {r.status_code}")


def test_multi_session():
    s1, _ = login(config.VOTERS[0])
    s2, _ = login(config.VOTERS[0])
    r = s1.get(url(config.ME_PATH), allow_redirects=False, timeout=15)
    report(
        "Login ganda: sesi pertama setelah login kedua",
        True,
        f"status sesi lama = {r.status_code} (302=digugurkan, 200=multi-device diizinkan)",
        warn=(r.status_code == 200),
    )


if __name__ == "__main__":
    for t in (
        test_user_enumeration,
        test_unauth_access,
        test_cookie_flags,
        test_token_randomness,
        test_session_fixation,
        test_logout_invalidates,
        test_multi_session,
        test_brute_force,
    ):
        try:
            t()
        except Exception as e:
            report(t.__name__, False, f"error: {e}")
    summary()
