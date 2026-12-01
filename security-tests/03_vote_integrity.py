"""
Uji Integritas Suara (poin 1.B) untuk Laravel E-Voting. PALING KRITIS.
Butuh minimal 4 pemilih SEGAR di config.VOTERS (reset data staging sebelum tiap run).
Jalankan: python 03_vote_integrity.py [--closed]
  --closed : jalankan saat jadwal voting DITUTUP/belum dibuka, untuk uji vote di luar jadwal.
"""
import sys
import threading
import config
from common import *


def test_unauth_vote():
    r = new_session().post(
        url(config.VOTE_PATH),
        data={config.CANDIDATE_FIELD: config.VALID_CANDIDATE_ID},
        allow_redirects=False,
        timeout=15,
    )
    report("Vote tanpa login ditolak", r.status_code in (302, 401, 403, 419), f"status {r.status_code}")


def test_double_vote_and_replay_and_change():
    s, _ = login(config.VOTERS[0])
    refresh_csrf(s, config.VOTE_PATH)
    r1 = cast_vote(s, config.VALID_CANDIDATE_ID)
    report("Vote pertama berhasil", is_success(r1), f"status {r1.status_code}")

    r2 = cast_vote(s, config.VALID_CANDIDATE_ID)
    report("Double vote (kandidat sama) ditolak", not is_success(r2), f"status {r2.status_code}")

    r3 = cast_vote(s, config.VALID_CANDIDATE_ID + 1)
    report("Ubah suara ke kandidat lain ditolak", not is_success(r3), f"status {r3.status_code}")

    # Replay: login ulang & kirim ulang request
    s_new, _ = login(config.VOTERS[0])
    refresh_csrf(s_new, config.VOTE_PATH)
    r4 = cast_vote(s_new, config.VALID_CANDIDATE_ID)
    report("Replay / vote ulang dari sesi baru ditolak", not is_success(r4), f"status {r4.status_code}")


def test_race_condition(n=30):
    s, _ = login(config.VOTERS[1])
    refresh_csrf(s, config.VOTE_PATH)
    barrier = threading.Barrier(n)
    results = []

    def worker():
        c = clone_session(s)
        barrier.wait()
        try:
            r = cast_vote(c, config.VALID_CANDIDATE_ID)
            results.append(is_success(r))
        except Exception:
            results.append(False)

    threads = [threading.Thread(target=worker) for _ in range(n)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    ok = sum(1 for x in results if x)
    report(
        f"Race condition: {n} request serentak -> hanya 1 sukses",
        ok == 1,
        f"{ok} sukses. Verifikasi juga di DB: jumlah suara kandidat hanya bertambah 1",
    )


def test_param_tampering():
    s, _ = login(config.VOTERS[2])
    refresh_csrf(s, config.VOTE_PATH)
    payloads = [
        ("candidate_id tidak ada", {config.CANDIDATE_FIELD: 999999}),
        ("candidate_id negatif", {config.CANDIDATE_FIELD: -1}),
        ("candidate_id string", {config.CANDIDATE_FIELD: "abc"}),
        ("candidate_id null", {config.CANDIDATE_FIELD: ""}),
        ("SQLi di candidate_id", {config.CANDIDATE_FIELD: "1 OR 1=1"}),
        ("tanpa candidate_id", {}),
    ]
    accepted_any = False
    for name, body in payloads:
        payload = {"_token": getattr(s, "_last_csrf", ""), **body}
        r = s.post(url(config.VOTE_PATH), data=payload, timeout=15)
        ok = not is_success(r)
        accepted_any |= not ok
        report(f"Tampering: {name} ditolak", ok, f"status {r.status_code}")
        if not ok:
            break
    if not accepted_any:
        for name, extra in [
            ("user_id orang lain", {"user_id": config.OTHER_USER_ID}),
            ("jumlah suara=100", {"votes": 100, "weight": 100}),
        ]:
            s2, _ = login(config.VOTERS[2])
            refresh_csrf(s2, config.VOTE_PATH)
            r = cast_vote(s2, config.VALID_CANDIDATE_ID, extra=extra)
            report(
                f"Tampering: field tambahan '{name}' diabaikan/ditolak",
                True,
                f"status {r.status_code} -> CEK DB: suara harus tercatat atas nama VOTERS[2], bobot 1",
                warn=True,
            )
            break


def test_csrf():
    s, _ = login(config.VOTERS[3])
    s.headers["Origin"] = "https://evil.example"
    s.headers["Referer"] = "https://evil.example/"
    # Kirim dengan _token palsu (simulasi form dari situs eksternal)
    r = s.post(
        url(config.VOTE_PATH),
        data={"_token": "csrf_palsu_dari_evil_site", config.CANDIDATE_FIELD: config.VALID_CANDIDATE_ID},
        allow_redirects=False,
        timeout=15,
    )
    report("CSRF: vote dengan token palsu dari Origin asing ditolak", r.status_code == 419, f"status {r.status_code}")


def test_closed_schedule():
    s, _ = login(config.VOTERS[0])
    refresh_csrf(s, config.VOTE_PATH)
    r = cast_vote(s, config.VALID_CANDIDATE_ID)
    report("Vote di luar jadwal ditolak SERVER-side", not is_success(r), f"status {r.status_code}")


if __name__ == "__main__":
    if "--closed" in sys.argv:
        tests = [test_closed_schedule]
    else:
        tests = [
            test_unauth_vote,
            test_double_vote_and_replay_and_change,
            test_race_condition,
            test_param_tampering,
            test_csrf,
        ]
    for t in tests:
        try:
            t()
        except Exception as e:
            report(t.__name__, False, f"error: {e}")
    summary()
