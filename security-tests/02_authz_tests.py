"""
Uji Otorisasi: privilege escalation, IDOR, hasil sementara (poin 1.A: 6-7, 1.C) untuk Laravel E-Voting.
Jalankan: python 02_authz_tests.py
"""
import config
from common import *


def test_admin_endpoints():
    s, _ = login(config.VOTERS[0])
    for p in config.ADMIN_PATHS:
        for method in ("GET", "POST", "DELETE"):
            r = s.request(
                method,
                url(p),
                data={"_token": getattr(s, "_last_csrf", "")},
                allow_redirects=False,
                timeout=15,
            )
            report(
                f"Pemilih -> {method} {p} ditolak",
                r.status_code in (302, 401, 403, 404, 405, 419),
                f"status {r.status_code}",
            )


def test_idor():
    s, _ = login(config.VOTERS[0])
    r = s.put(
        url(config.USER_DETAIL_PATH.format(id=config.OTHER_USER_ID)),
        data={"_token": getattr(s, "_last_csrf", ""), "name": "Hacked"},
        allow_redirects=False,
        timeout=15,
    )
    report(
        f"IDOR: ubah data user id={config.OTHER_USER_ID}",
        r.status_code in (302, 401, 403, 404, 405, 419),
        f"status {r.status_code}",
    )
    leaked = 0
    for i in range(1, 21):
        r = s.get(url(config.USER_DETAIL_PATH.format(id=i)), allow_redirects=False, timeout=15)
        if r.status_code == 200:
            leaked += 1
    report("IDOR: enumerasi ID 1-20", leaked == 0, f"{leaked} respons 200")


def test_results_before_close():
    s, _ = login(config.VOTERS[0])
    r = s.get(url(config.RESULTS_PATH), allow_redirects=False, timeout=15)
    report(
        "Hasil admin tidak terlihat oleh pemilih",
        r.status_code in (302, 401, 403, 404),
        f"status {r.status_code}",
    )


def test_mass_assignment():
    s, _ = login(config.VOTERS[0])
    refresh_csrf(s, config.ME_PATH)
    s.patch(
        url(config.ME_PATH),
        data={
            "_token": getattr(s, "_last_csrf", ""),
            "role": "admin",
            "is_admin": "1",
            "sudah_memilih": "0",
        },
        allow_redirects=False,
        timeout=15,
    )
    # Pastikan setelah PATCH /profile, pemilih tetap tidak bisa masuk ke /admin
    check_admin = s.get(url("/admin"), allow_redirects=False, timeout=15)
    report(
        "Mass assignment: ubah role lewat profil tidak mengangkat hak akses ke /admin",
        check_admin.status_code in (302, 401, 403),
        f"status /admin = {check_admin.status_code}",
    )


if __name__ == "__main__":
    for t in (test_admin_endpoints, test_idor, test_results_before_close, test_mass_assignment):
        try:
            t()
        except Exception as e:
            report(t.__name__, False, f"error: {e}")
    summary()
