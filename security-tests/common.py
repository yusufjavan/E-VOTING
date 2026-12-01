import re
import sys
import requests
import config

G, R, Y, E = "\033[92m", "\033[91m", "\033[93m", "\033[0m"
RESULTS = []

CSRF_INPUT_RE = re.compile(r'name="_token"\s+value="([^"]+)"')
CSRF_META_RE = re.compile(r'<meta\s+name="csrf-token"\s+content="([^"]+)"')


def report(name, ok, detail="", warn=False):
    tag = f"{Y}WARN{E}" if warn else (f"{G}PASS{E}" if ok else f"{R}FAIL{E}")
    print(f"[{tag}] {name}" + (f"  -> {detail}" if detail else ""))
    RESULTS.append((name, "WARN" if warn else ("PASS" if ok else "FAIL")))


def summary():
    p = sum(1 for _, s in RESULTS if s == "PASS")
    w = sum(1 for _, s in RESULTS if s == "WARN")
    f = sum(1 for _, s in RESULTS if s == "FAIL")
    print(f"\nRingkasan: {p} PASS, {w} WARN (cek manual), {f} FAIL")
    sys.exit(1 if f else 0)


def url(path):
    return config.BASE_URL + path


def extract_csrf_token(html):
    if not html:
        return None
    m = CSRF_INPUT_RE.search(html) or CSRF_META_RE.search(html)
    return m.group(1) if m else None


def new_session():
    s = requests.Session()
    s.verify = config.VERIFY_TLS
    s.headers["User-Agent"] = "evoting-security-test"
    s.headers.update(config.EXTRA_HEADERS)
    return s


def refresh_csrf(s, path=None):
    target = path or config.LOGIN_PATH
    r = s.get(url(target), timeout=15)
    tok = extract_csrf_token(r.text)
    if tok:
        s.headers["X-CSRF-TOKEN"] = tok
        s._last_csrf = tok
    return tok


def login(creds, session=None):
    s = session or new_session()
    tok = refresh_csrf(s, config.LOGIN_PATH)
    body = {
        config.USERNAME_FIELD: creds["username"],
        config.PASSWORD_FIELD: creds["password"],
    }
    if tok and not config.LOGIN_AS_JSON:
        body["_token"] = tok
    kw = {"json": body} if config.LOGIN_AS_JSON else {"data": body}
    r = s.post(url(config.LOGIN_PATH), timeout=15, **kw)
    # Perbarui token CSRF dari halaman tujuan jika tersedia
    new_tok = extract_csrf_token(r.text)
    if new_tok:
        s.headers["X-CSRF-TOKEN"] = new_tok
        s._last_csrf = new_tok
    if r.ok and config.TOKEN_JSON_KEY:
        try:
            s.headers["Authorization"] = "Bearer " + r.json()[config.TOKEN_JSON_KEY]
        except Exception:
            pass
    return s, r


def clone_session(s):
    c = new_session()
    c.headers.update(s.headers)
    c.cookies.update(s.cookies)
    if hasattr(s, "_last_csrf"):
        c._last_csrf = s._last_csrf
    return c


def cast_vote(s, candidate_id, extra=None, skip_csrf=False):
    tok = None
    if not skip_csrf:
        tok = getattr(s, "_last_csrf", None) or refresh_csrf(s, config.VOTE_PATH)
    body = {config.CANDIDATE_FIELD: candidate_id}
    if tok:
        body["_token"] = tok
    if extra:
        body.update(extra)
    return s.post(url(config.VOTE_PATH), data=body, timeout=15)


def is_success(r):
    """Untuk Laravel web voting, suara berhasil dicatat jika pesan sukses muncul di halaman /pilih."""
    if r.status_code != 200:
        return False
    low = r.text.lower()
    return "terima kasih, suara anda telah berhasil dicatat" in low
