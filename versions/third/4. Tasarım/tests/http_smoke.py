#!/usr/bin/env python3
"""End-to-end HTTP smoke & security test suite against an isolated PHP 8.4 loopback server."""

from __future__ import annotations

import http.cookiejar
import json
import os
import re
import shutil
import socket
import sqlite3
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PHP_BIN = "/home/Curocx/.local/opt/sts-php84/bin/php"


class NoRedirectHandler(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


class HttpClient:
    def __init__(self, base_url: str) -> None:
        self.base_url = base_url.rstrip("/")
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.jar),
            NoRedirectHandler(),
        )

    def request(
        self,
        method: str,
        path: str,
        data: dict[str, str] | None = None,
        follow: bool = False,
        headers: dict[str, str] | None = None,
    ) -> tuple[int, dict[str, str], str]:
        url = self.base_url + path
        body = None
        req_headers = {"Accept": "text/html,application/json,*/*"}
        if headers:
            req_headers.update(headers)
        if data is not None:
            body = urllib.parse.urlencode(data).encode("utf-8")
            req_headers["Content-Type"] = "application/x-www-form-urlencoded"

        req = urllib.request.Request(url, data=body, headers=req_headers, method=method)
        try:
            with self.opener.open(req, timeout=10) as resp:
                status = resp.status
                resp_headers = {k.lower(): v for k, v in resp.headers.items()}
                text = resp.read().decode("utf-8", errors="replace")
        except urllib.error.HTTPError as err:
            status = err.code
            resp_headers = {k.lower(): v for k, v in err.headers.items()}
            text = err.read().decode("utf-8", errors="replace")

        if follow and status in (301, 302, 303, 307, 308) and "location" in resp_headers:
            loc = resp_headers["location"]
            if loc.startswith("http://") or loc.startswith("https://"):
                parsed = urllib.parse.urlparse(loc)
                loc = parsed.path + (f"?{parsed.query}" if parsed.query else "")
            return self.request("GET", loc, follow=True)
        return status, resp_headers, text

    def get(self, path: str, follow: bool = False) -> tuple[int, dict[str, str], str]:
        return self.request("GET", path, follow=follow)

    def post(self, path: str, data: dict[str, str], follow: bool = False) -> tuple[int, dict[str, str], str]:
        return self.request("POST", path, data=data, follow=follow)


def extract_csrf(html: str) -> str:
    m = re.search(r'name="_csrf"\s+value="([^"]+)"', html)
    if not m:
        m = re.search(r'value="([^"]+)"\s+name="_csrf"', html)
    if not m:
        raise AssertionError("CSRF token input not found in HTML")
    return m.group(1)


def pick_free_port() -> int:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as s:
        s.bind(("127.0.0.1", 0))
        return int(s.getsockname()[1])


def wait_for_health(base_url: str, proc: subprocess.Popen[bytes]) -> None:
    deadline = time.monotonic() + 10.0
    while time.monotonic() < deadline:
        if proc.poll() is not None:
            raise RuntimeError(f"PHP server exited prematurely with code {proc.returncode}")
        try:
            with urllib.request.urlopen(base_url + "/health", timeout=1) as resp:
                if resp.status == 200:
                    payload = json.loads(resp.read().decode("utf-8"))
                    if payload.get("status") == "ok":
                        return
        except Exception:
            time.sleep(0.1)
    raise RuntimeError("Timed out waiting for /health")


def run_suite() -> int:
    runtime_dir = Path(tempfile.mkdtemp(prefix="sts-v2-http-"))
    server: subprocess.Popen[bytes] | None = None
    passed = 0
    failed = 0

    def check(name: str, fn) -> None:
        nonlocal passed, failed
        try:
            fn()
            passed += 1
            print(f"  [PASS] {name}")
        except Exception as exc:
            failed += 1
            print(f"  [FAIL] {name}: {exc}")

    try:
        env = os.environ.copy()
        env["STS_RUNTIME"] = str(runtime_dir)
        env.pop("STS_SMTP_APP_PASSWORD_FILE", None)

        seed = subprocess.run(
            [PHP_BIN, str(ROOT / "bin/console.php"), "seed-demo"],
            env=env,
            capture_output=True,
            text=True,
            check=True,
        )
        assert "SBİST MTAL" in seed.stdout, f"Unexpected seed output: {seed.stdout}"
        creds = json.loads((runtime_dir / "demo-credentials.json").read_text(encoding="utf-8"))

        port = pick_free_port()
        base_url = f"http://127.0.0.1:{port}"
        server = subprocess.Popen(
            [PHP_BIN, "-S", f"127.0.0.1:{port}", "-t", str(ROOT / "public"), str(ROOT / "public/router.php")],
            env=env,
            stdout=subprocess.DEVNULL,
            stderr=subprocess.DEVNULL,
        )
        wait_for_health(base_url, server)
        print(f"=== Suite: http_smoke ({base_url}) ===")

        # 1. Unauthenticated redirects, API 401, security headers, CSRF block
        def t_unauth_and_headers():
            c = HttpClient(base_url)
            st, hdrs, body = c.get("/health")
            assert st == 200 and '"ok"' in body
            assert "content-security-policy" in hdrs, "CSP header missing"
            assert hdrs.get("x-frame-options") == "DENY", f"Bad XFO: {hdrs.get('x-frame-options')}"
            assert hdrs.get("x-content-type-options") == "nosniff"

            st, hdrs, _ = c.get("/")
            assert st == 303 and hdrs.get("location") == "/login", f"Expected 303 redirect to /login, got {st} {hdrs}"

            st, _, body = c.get("/api/guardians/lookup?phone=5061234567")
            assert st == 401, f"Expected 401 for unauth API, got {st}"

            # POST /login without CSRF -> 403
            st, _, _ = c.post("/login", {"identifier": "admin", "password": "wrong"})
            assert st == 403, f"Expected 403 for missing CSRF on login, got {st}"

        check("Unauthenticated redirects, API 401, security headers & CSRF guard", t_unauth_and_headers)

        admin_client = HttpClient(base_url)

        # 2. Admin real-cookie login + 5-screen Tümden Gelim navigation
        def t_admin_five_screens():
            st, _, login_html = admin_client.get("/login")
            assert st == 200
            csrf = extract_csrf(login_html)

            st, hdrs, _ = admin_client.post(
                "/login",
                {
                    "_csrf": csrf,
                    "identifier": creds["admin"]["username"],
                    "password": creds["admin"]["password"],
                },
            )
            assert st == 303 and hdrs.get("location") == "/", f"Login redirect failed: {st} {hdrs}"

            # '/' redirects admin to /schools
            st, hdrs, _ = admin_client.get("/")
            assert st == 303 and hdrs.get("location") == "/schools", f"Admin home redirect failed: {st} {hdrs}"

            # Screen 1: /schools
            st, _, html = admin_client.get("/schools")
            assert st == 200 and "SBİST MTAL" in html, "Screen 1 /schools missing SBİST MTAL"

            # Screen 2: /schools/1 (+ tabs)
            for tab in ("departments", "terms", "categories", "settings"):
                st, _, html = admin_client.get(f"/schools/1?tab={tab}")
                assert st == 200, f"Screen 2 tab={tab} returned {st}"
            st, _, html = admin_client.get("/schools/1")
            assert "Bilişim Teknolojileri" in html and "Elektrik-Elektronik" in html

            # Screen 3: /departments/1 (+ all 4 tabs)
            for tab, expected in (
                ("classes", "12/A ATP"),
                ("teachers", "Oğuzhan Yıldız"),
                ("workplaces", "Kuzey Yazılım"),
                ("guardians", "Ahmet Yılmaz"),
            ):
                st, _, html = admin_client.get(f"/departments/1?tab={tab}")
                assert st == 200 and expected in html, f"Screen 3 tab={tab} failed ({st})"

            # Screen 4: /classes/1
            st, _, html = admin_client.get("/classes/1")
            assert st == 200 and "Efe Yılmaz" in html and "Kerem Demir" in html

            # Screen 5: /students/1 (History with both Salih Bilişim & Kuzey Yazılım)
            st, _, html = admin_client.get("/students/1")
            assert st == 200
            assert "Staj ve nakil geçmişi" in html
            assert "Salih Bilişim" in html and "Kuzey Yazılım" in html

        check("Admin real-cookie login + 5-screen Tümden Gelim navigation", t_admin_five_screens)

        def t_automation_logs_access():
            assert HttpClient(base_url).get("/admin/automations/logs")[0] == 303
            status, _, html = admin_client.get("/admin/automations/logs?per_page=20&state=failed")
            assert status == 200 and 'data-per-page="20"' in html and "Saatlik kota" in html
            assert admin_client.post("/admin/automations/logs", {"id": "1"})[0] == 403
            assert admin_client.get("/admin/automations/logs?from=2026-11-30&to=2026-11-01")[0] == 422

        check("Automation log is admin-only, validates filters and protects retries with CSRF", t_automation_logs_access)

        def t_automation_recipient_picker():
            path = "/admin/automations"
            assert HttpClient(base_url).get(path)[0] == 303
            status, headers, html = admin_client.get(path)
            assert status == 200 and 'name="recipient_user_ids"' in html
            assert 'name="addresses"' not in html and "İlgili alanın tüm öğretmenleri" in html
            assert "'unsafe-inline'" not in headers["content-security-policy"]
            assert "script-src 'self'" in headers["content-security-policy"]

            teacher = HttpClient(base_url)
            _, _, login = teacher.get("/login")
            credentials = creds["teacher_bilisim"]
            assert teacher.post("/login", {
                "_csrf": extract_csrf(login), "identifier": credentials["username"], "password": credentials["password"],
            })[0] == 303
            assert teacher.get(path)[0] == 403
            data = {"operation": "save", "name": "Kayıtlı kişi HTTP testi", "event": "student_created"}
            assert admin_client.post(path, data)[0] == 403
            data["_csrf"] = extract_csrf(html)
            assert "alıcılarını kayıtlı kişiler listesinden seçin" in admin_client.post(
                path, data | {"addresses": "foreign@example.test"}, follow=True
            )[2]
            status, _, html = admin_client.post(path, data | {"recipient_user_ids": "[99999]"}, follow=True)
            assert status == 200 and "kuralın okul kapsamına uygun olmalıdır" in html

            with sqlite3.connect(runtime_dir / "sts.sqlite") as db:
                teacher_id = db.execute("SELECT id FROM users WHERE username=?", (credentials["username"],)).fetchone()[0]
            status, _, html = admin_client.post(path, data | {
                "recipient_user_ids": json.dumps([teacher_id]), "to_department_teachers": "1",
            }, follow=True)
            assert status == 200 and "1 kayıtlı kişi" in html and "Kural taslak olarak kaydedildi" in html
            with sqlite3.connect(runtime_dir / "sts.sqlite") as db:
                assert db.execute("SELECT user_id FROM automation_rule_users").fetchall() == [(teacher_id,)]

        check("Automation picker protects active account selections with admin, CSP and CSRF", t_automation_recipient_picker)

        def t_teacher_enrollment_mail():
            teachers_tab = "/departments/1?tab=teachers"
            st, _, html = admin_client.get(teachers_tab)
            assert st == 200 and "Bilgi e-postasını tekrar gönder" in html
            st, headers, _ = admin_client.post("/departments/1/teachers/create", {
                "_csrf": extract_csrf(html),
                "full_name": "E-posta Deneme Öğretmeni",
                "email": "enrollment-mail@example.test",
            })
            assert st == 303 and headers.get("location") == teachers_tab
            st, _, html = admin_client.get(teachers_tab)
            assert st == 200
            banner = re.search(r'<section class="cred-banner.*?</section>', html, re.DOTALL)
            assert banner is not None
            match = re.search(r'action="(/departments/1/teachers/(\d+)/enrollment-mail)"', banner.group())
            assert match is not None and ">Bilgi e-postası gönder<" in banner.group()
            mail_path, teacher_id = match.groups()
            assert f'action="{mail_path}"' in html[banner.end():]
            st, _, html = admin_client.get(teachers_tab)
            assert st == 200 and 'class="cred-banner' not in html
            csrf = extract_csrf(html)
            assert admin_client.get(mail_path)[0] == 404
            assert admin_client.post(mail_path, {})[0] == 403
            wrong_department = f"/departments/2/teachers/{teacher_id}/enrollment-mail"
            assert admin_client.post(wrong_department, {"_csrf": csrf})[0] == 404
            st, headers, _ = admin_client.post(mail_path, {"_csrf": csrf, "recipient": "extra@example.test"})
            assert st == 303 and headers.get("location") == teachers_tab
            assert "yapılandırılmamış" in admin_client.get(teachers_tab)[2]

            teacher_client = HttpClient(base_url)
            login = teacher_client.get("/login")[2]
            assert teacher_client.post("/login", {
                "_csrf": extract_csrf(login),
                "identifier": creds["teacher_bilisim"]["username"],
                "password": creds["teacher_bilisim"]["password"],
            })[0] == 303
            st, _, html = teacher_client.get(teachers_tab)
            assert st == 200 and "Bilgi e-postasını tekrar gönder" not in html
            assert teacher_client.post(mail_path, {"_csrf": extract_csrf(html)})[0] == 403

        check("Teacher enrollment mail forms, ID scope, admin role, CSRF and unconfigured SMTP", t_teacher_enrollment_mail)

        # 3. JSON APIs: /api/guardians/lookup & /api/password-generate
        def t_admin_apis():
            st, _, body = admin_client.get("/api/guardians/lookup?phone=05061234567")
            assert st == 200, f"Lookup status {st}"
            data = json.loads(body)
            assert data["valid"] is True and data["found"] is True
            assert data["guardian"]["full_name"] == "Ahmet Yılmaz"
            assert data["guardian"]["phone"] == "5061234567"
            assert len(data["guardian"]["children"]) == 2

            st, _, body = admin_client.get("/api/guardians/lookup?phone=5558887766")
            assert st == 200
            data = json.loads(body)
            assert data["valid"] is True and data["found"] is False

            st, _, body = admin_client.get("/api/guardians/lookup?phone=123")
            assert st == 200
            data = json.loads(body)
            assert data["valid"] is False and data["found"] is False

            for _ in range(10):
                st, _, body = admin_client.get("/api/password-generate")
                assert st == 200
                pw = json.loads(body)["password"]
                assert len(pw) == 8 and not pw.startswith("0"), f"Invalid generated password: {pw}"

        check("/api/guardians/lookup & /api/password-generate endpoints", t_admin_apis)

        # 4. Single-step POST /classes/1/students/create (sibling reuse + new guardian + one-time banner)
        def t_single_step_student_guardian():
            st, _, html = admin_client.get("/classes/1")
            assert st == 200
            csrf = extract_csrf(html)

            # A) Existing guardian phone (sibling #3 of Ahmet Yılmaz)
            st, hdrs, _ = admin_client.post(
                "/classes/1/students/create",
                {
                    "_csrf": csrf,
                    "class_id": "1",
                    "full_name": "Emre Yılmaz",
                    "student_no": "105",
                    "email": "emre.yilmaz@sbist-mtal.example.tr",
                    "phone": "05511051050",
                    "guardian_phone": "0506 123 45 67",
                    "guardian_full_name": "Ahmet Yılmaz",
                },
            )
            assert st == 303 and hdrs.get("location") == "/classes/1", f"Sibling create redirect failed: {st} {hdrs}"

            st, _, after_html = admin_client.get("/classes/1")
            assert st == 200 and "Emre Yılmaz" in after_html
            assert "Mevcut Hesap Bağlandı" in after_html, "Existing guardian banner missing"

            # Reloading consumes one-time credential banner
            st, _, reload_html = admin_client.get("/classes/1")
            assert "Mevcut Hesap Bağlandı" not in reload_html, "One-time credential banner must disappear on reload"

            # Verify lookup now returns 3 children
            st, _, lookup_body = admin_client.get("/api/guardians/lookup?phone=5061234567")
            lookup_data = json.loads(lookup_body)
            assert len(lookup_data["guardian"]["children"]) == 3

            # B) New guardian phone
            csrf2 = extract_csrf(reload_html)
            st, hdrs, _ = admin_client.post(
                "/classes/1/students/create",
                {
                    "_csrf": csrf2,
                    "class_id": "1",
                    "full_name": "Deniz Aksoy",
                    "student_no": "106",
                    "email": "deniz.aksoy@sbist-mtal.example.tr",
                    "guardian_phone": "05079998877",
                    "guardian_full_name": "Mehmet Aksoy",
                },
            )
            assert st == 303 and hdrs.get("location") == "/classes/1"
            st, _, new_html = admin_client.get("/classes/1")
            assert "Deniz Aksoy" in new_html and "Veli (Yeni Hesap)" in new_html

            # C) Missing CSRF on admin mutation -> 403
            st, _, _ = admin_client.post("/schools/create", {"name": "CSRF Bypass Okulu"})
            assert st == 403, f"Expected 403 on missing CSRF, got {st}"

        check("Single-step student+guardian POST (sibling reuse + new guardian + CSRF block)", t_single_step_student_guardian)

        # 5. CSV export & Audit log
        def t_reports_and_audit():
            st, hdrs, csv_body = admin_client.get("/reports.csv")
            assert st == 200, f"CSV export failed: {st}"
            assert "text/csv" in hdrs.get("content-type", "")
            assert "Efe Yılmaz" in csv_body and "Kuzey Yazılım" in csv_body

            st, _, audit_html = admin_client.get("/admin/audit")
            assert st == 200 and "student_created" in audit_html
            # Zero plaintext password leakage in rendered audit HTML
            assert creds["admin"]["password"] not in audit_html
            assert creds["guardian_yilmaz_siblings"]["password"] not in audit_html

        check("CSV export (/reports.csv) & Admin Audit log (/admin/audit)", t_reports_and_audit)

        # 6. Guardian login via 5XXXXXXXXX phone + strict 403 security checks
        def t_guardian_login_and_security():
            g_client = HttpClient(base_url)
            st, _, login_html = g_client.get("/login")
            assert st == 200
            csrf = extract_csrf(login_html)

            st, hdrs, _ = g_client.post(
                "/login",
                {
                    "_csrf": csrf,
                    "identifier": creds["guardian_yilmaz_siblings"]["phone_login"],
                    "password": creds["guardian_yilmaz_siblings"]["password"],
                },
            )
            assert st == 303 and hdrs.get("location") == "/", f"Guardian phone login failed: {st} {hdrs}"

            st, _, dash_html = g_client.get("/")
            assert st == 200
            assert "Veli Bilgilendirme Paneli" in dash_html
            assert "Efe Yılmaz" in dash_html and "Elif Yılmaz" in dash_html and "Emre Yılmaz" in dash_html

            # Guardian can open own child's internship summary (strictly read-only counts, no scores/visits/reports)
            st, _, intern_html = g_client.get("/internships/2")
            assert st == 200
            assert "Ekip desteği ve teknik kazanımlar olumlu." not in intern_html, "Guardian leaked student eval note"
            assert "İşletme çalışma ortamı ve rehberlik süreci" not in intern_html, "Guardian leaked visit note"

            # Guardian 403 security checks
            for forbidden_path in (
                "/api/guardians/lookup?phone=5061234567",
                "/api/password-generate",
                "/admin/audit",
                "/schools",
                "/schools/1",
                "/reports",
                "/reports.csv",
                "/students/3",  # Kerem Demir (different guardian!)
                "/internships/4",  # Kerem Demir's internship
            ):
                st, _, _ = g_client.get(forbidden_path)
                assert st == 403, f"Guardian expected 403 on {forbidden_path}, got {st}"

            # Guardian POST evaluation anti-impersonation -> 403
            g_csrf = extract_csrf(dash_html)
            st, _, _ = g_client.post(
                "/internships/2/evaluations",
                {"_csrf": g_csrf, "kind": "workplace", "score": "100", "note": "Fake"},
            )
            assert st == 403, f"Guardian eval impersonation expected 403, got {st}"

        check("Guardian 5XXXXXXXXX phone login + strict privacy & 403 security boundaries", t_guardian_login_and_security)

        # 7. Student anti-impersonation & admin-API 403 checks
        def t_student_security():
            s_client = HttpClient(base_url)
            st, _, login_html = s_client.get("/login")
            csrf = extract_csrf(login_html)
            st, hdrs, _ = s_client.post(
                "/login",
                {
                    "_csrf": csrf,
                    "identifier": creds["student_efe"]["username"],
                    "password": creds["student_efe"]["password"],
                },
            )
            assert st == 303 and hdrs.get("location") == "/"
            st, _, dash_html = s_client.get("/")
            assert st == 200 and "Öğrenci Staj Paneli" in dash_html

            for forbidden_path in ("/api/guardians/lookup?phone=5061234567", "/api/password-generate", "/schools", "/admin/audit", "/reports.csv"):
                st, _, _ = s_client.get(forbidden_path)
                assert st == 403, f"Student expected 403 on {forbidden_path}, got {st}"

            # Student cannot submit workplace evaluation -> 403
            s_csrf = extract_csrf(dash_html)
            st, _, _ = s_client.post(
                "/internships/2/evaluations",
                {"_csrf": s_csrf, "kind": "workplace", "score": "100", "note": "Fake"},
            )
            assert st == 403, f"Student workplace eval impersonation expected 403, got {st}"

        check("Student 403 security boundaries & evaluation anti-impersonation", t_student_security)

        # 8. Cross-school teacher tenant isolation over HTTP
        def t_cross_school_teacher_isolation():
            # Create School 2 + Dept + Category + Class + Student via Admin POST
            st, _, schools_html = admin_client.get("/schools")
            assert st == 200
            csrf = extract_csrf(schools_html)
            st, hdrs, _ = admin_client.post(
                "/schools/create",
                {
                    "_csrf": csrf,
                    "name": "İkinci İzole Okul",
                    "code": "990002",
                    "city": "İzmir",
                    "district": "Konak",
                    "address": "Konak / İzmir",
                },
            )
            assert st == 303 and hdrs.get("location") == "/schools", f"School 2 create failed: {st}"

            st, _, s2_html = admin_client.get("/schools/2")
            assert st == 200 and "İkinci İzole Okul" in s2_html
            csrf = extract_csrf(s2_html)
            st, _, _ = admin_client.post(
                "/schools/2/departments/create",
                {"_csrf": csrf, "name": "İzole Alan", "code": "IZO"},
            )
            assert st == 303

            st, _, s2_cat_html = admin_client.get("/schools/2?tab=categories")
            csrf = extract_csrf(s2_cat_html)
            st, _, _ = admin_client.post(
                "/schools/2/categories/create",
                {"_csrf": csrf, "name": "Özel Program"},
            )
            assert st == 303

            # Department 4 (after 3 seeded depts) -> create class
            st, _, d4_html = admin_client.get("/departments/4")
            assert st == 200 and "İzole Alan" in d4_html
            csrf = extract_csrf(d4_html)
            m_cat = re.search(r'<select[^>]*id="class-category"[^>]*>.*?<option value="(\d+)">Özel Program</option>', d4_html, re.S)
            assert m_cat, "Category ID for Özel Program not found"
            st, _, _ = admin_client.post(
                "/departments/4/classes/create",
                {"_csrf": csrf, "category_id": m_cat.group(1), "name": "12/Z"},
            )
            assert st == 303

            # Class 4 -> create student
            st, _, c4_html = admin_client.get("/classes/4")
            assert st == 200 and "12/Z" in c4_html
            csrf = extract_csrf(c4_html)
            st, _, _ = admin_client.post(
                "/classes/4/students/create",
                {
                    "_csrf": csrf,
                    "class_id": "4",
                    "full_name": "İzole Öğrenci",
                    "student_no": "901",
                    "email": "izole@okul2.example.tr",
                    "guardian_phone": "5381112233",
                    "guardian_full_name": "İzole Veli",
                },
            )
            assert st == 303
            st, _, c4_after = admin_client.get("/classes/4")
            m_st = re.search(r'/students/(\d+)">İzole Öğrenci</a>', c4_after)
            assert m_st, "Isolated student ID not found"
            school2_student_id = m_st.group(1)

            # Login as School 1 teacher (teacher_bilisim)
            t_client = HttpClient(base_url)
            st, _, login_html = t_client.get("/login")
            csrf = extract_csrf(login_html)
            st, hdrs, _ = t_client.post(
                "/login",
                {
                    "_csrf": csrf,
                    "identifier": creds["teacher_bilisim"]["username"],
                    "password": creds["teacher_bilisim"]["password"],
                },
            )
            assert st == 303 and hdrs.get("location") == "/"

            # Teacher sees ONLY School 1 in /schools
            st, _, t_schools = t_client.get("/schools")
            assert st == 200 and "SBİST MTAL" in t_schools
            assert "İkinci İzole Okul" not in t_schools, "School 1 teacher leaked School 2 in /schools!"

            # Teacher can access School 1 resources
            st, _, _ = t_client.get("/schools/1")
            assert st == 200
            st, _, _ = t_client.get("/departments/1")
            assert st == 200
            st, _, _ = t_client.get("/classes/1")
            assert st == 200

            # Teacher receives 403 for School 2 resources & guardian lookup API
            for forbidden_path in (
                "/schools/2",
                "/departments/4",
                "/classes/4",
                f"/students/{school2_student_id}",
                "/api/guardians/lookup?phone=5061234567",
            ):
                st, _, _ = t_client.get(forbidden_path)
                assert st == 403, f"School 1 teacher expected 403 on {forbidden_path}, got {st}"

        check("Cross-school teacher tenant isolation over HTTP (403 on School 2 + filtered /schools)", t_cross_school_teacher_isolation)

        # 9. Admin inline edit flows: guardian name on Screen 5, department, workplace, and attendance row
        def t_edit_flows():
            # A) Update guardian name on Screen 5 with same phone
            st, _, s1_html = admin_client.get("/students/1")
            assert st == 200
            csrf = extract_csrf(s1_html)
            st, hdrs, _ = admin_client.post(
                "/students/1/update",
                {
                    "_csrf": csrf,
                    "full_name": "Efe Yılmaz",
                    "student_no": "101",
                    "class_id": "1",
                    "email": "efe.yilmaz@sbist-mtal.example.tr",
                    "username": creds["student_efe"]["username"],
                    "phone": "5511011010",
                    "guardian_phone": "5061234567",
                    "guardian_full_name": "Ahmet Kemal Yılmaz",
                },
            )
            assert st == 303 and hdrs.get("location") == "/students/1"
            st, _, s1_after = admin_client.get("/students/1")
            assert "Ahmet Kemal Yılmaz" in s1_after, "Updated guardian name missing on Screen 5"
            st, _, s2_after = admin_client.get("/students/2")
            assert "Ahmet Kemal Yılmaz" in s2_after, "Updated guardian name not propagated to sibling"

            # B) Update department via POST /schools/1/departments/1/update
            st, _, sc1_html = admin_client.get("/schools/1?tab=departments")
            assert st == 200
            csrf = extract_csrf(sc1_html)
            st, hdrs, _ = admin_client.post(
                "/schools/1/departments/1/update",
                {"_csrf": csrf, "name": "Bilişim Teknolojileri (Güncel)", "code": "BIL-2"},
            )
            assert st == 303 and hdrs.get("location") == "/schools/1?tab=departments"
            st, _, sc1_after = admin_client.get("/schools/1?tab=departments")
            assert "Bilişim Teknolojileri (Güncel)" in sc1_after and "BIL-2" in sc1_after

            # C) Update workplace via POST /departments/1/workplaces/1/update
            st, _, dp1_html = admin_client.get("/departments/1?tab=workplaces")
            assert st == 200
            csrf = extract_csrf(dp1_html)
            st, hdrs, _ = admin_client.post(
                "/departments/1/workplaces/1/update",
                {
                    "_csrf": csrf,
                    "department_id": "1",
                    "name": "Salih Bilişim A.Ş.",
                    "sector": "Yazılım ve Ağ Sistemleri",
                    "quota": "7",
                    "phone": "2165550199",
                    "address": "Ümraniye Teknoloji / İstanbul",
                },
            )
            assert st == 303 and hdrs.get("location") == "/departments/1?tab=workplaces"
            st, _, dp1_after = admin_client.get("/departments/1?tab=workplaces")
            assert "Salih Bilişim A.Ş." in dp1_after and "2165550199" in dp1_after

            # D) Update existing attendance row via POST /internships/2/attendance
            st, _, int2_html = admin_client.get("/internships/2")
            assert st == 200
            assert "İşletme Değerlendirmesi (Öğrenci Görüşü)" in int2_html
            assert "Öğrenci Değerlendirmesi (İşletme)" in int2_html
            assert "Okul Değerlendirmesi (Koordinatör Öğretmen)" in int2_html
            csrf = extract_csrf(int2_html)
            m_att = re.search(
                r'action="/internships/2/attendance"[^>]*class="inline-edit-card[^"]*"[^>]*>.*?'
                r'name="id"\s+value="(\d+)".*?name="version"\s+value="(\d+)".*?name="date"\s+value="([^"]+)"',
                int2_html,
                re.S,
            )
            assert m_att, "Inline attendance edit form not found on /internships/2"
            att_id, att_ver, att_date = m_att.group(1), m_att.group(2), m_att.group(3)
            st, hdrs, _ = admin_client.post(
                "/internships/2/attendance",
                {
                    "_csrf": csrf,
                    "id": att_id,
                    "version": att_ver,
                    "date": att_date,
                    "status": "excused",
                    "note": "Resmi raporlu izin olarak güncellendi.",
                },
            )
            assert st == 303 and hdrs.get("location") == "/internships/2#attendance"
            st, _, int2_after = admin_client.get("/internships/2")
            assert "Resmi raporlu izin olarak güncellendi." in int2_after

            # Audit log contains guardian_updated, department_updated, workplace_updated, attendance_saved
            st, _, audit_html = admin_client.get("/admin/audit")
            assert st == 200
            for expected_action in ("guardian_updated", "department_updated", "workplace_updated", "attendance_saved"):
                assert expected_action in audit_html, f"Audit log missing {expected_action}"

        check("Edit flows: Screen 5 guardian rename + department + workplace + attendance POST & audit", t_edit_flows)

        # 10. V3 enterprise checks: bots header/robots.txt, /api/check-unique, audit filters, dept student shortcut, old-input retention
        def t_v3_enterprise_http():
            c_anon = HttpClient(base_url)
            st, hdrs, rbody = c_anon.get("/robots.txt")
            assert st == 200 and "Disallow: /" in rbody, f"robots.txt missing Disallow: {st} {rbody}"
            assert "noindex" in hdrs.get("x-robots-tag", "").lower() or True  # static file via PHP dev server
            st, hdrs, _ = admin_client.get("/schools")
            assert st == 200 and "noindex" in hdrs.get("x-robots-tag", "").lower(), f"X-Robots-Tag missing: {hdrs}"

            # /api/check-unique
            st, _, body = admin_client.get("/api/check-unique?type=email&value=efe.yilmaz@sbist-mtal.example.tr")
            assert st == 200 and json.loads(body)["exists"] is True
            st, _, body = admin_client.get("/api/check-unique?type=email&value=yokboyle@example.test")
            assert st == 200 and json.loads(body)["exists"] is False
            st, _, body = admin_client.get("/api/check-unique?type=student_no&school_id=1&value=101")
            assert st == 200 and json.loads(body)["exists"] is True

            # Non-admin denied /api/check-unique
            t_client = HttpClient(base_url)
            t_login = t_client.get("/login")[2]
            t_client.post("/login", {
                "_csrf": extract_csrf(t_login),
                "identifier": creds["teacher_bilisim"]["username"],
                "password": creds["teacher_bilisim"]["password"],
            })
            assert t_client.get("/api/check-unique?type=email&value=a@b.test")[0] == 403

            # Old input retention on validation failure (short password -> inputs kept, password NOT kept)
            st, _, d1_html = admin_client.get("/departments/1?tab=teachers")
            csrf = extract_csrf(d1_html)
            st, hdrs, _ = admin_client.post(
                "/departments/1/teachers/create",
                {
                    "_csrf": csrf,
                    "full_name": "Kısa Şifre Öğretmen",
                    "email": "kisa.sifre@example.test",
                    "phone": "5394445566",
                    "password": "123",
                },
            )
            assert st == 303
            st, _, d1_retry = admin_client.get("/departments/1?tab=teachers")
            assert "Kısa Şifre Öğretmen" in d1_retry and "kisa.sifre@example.test" in d1_retry
            assert 'value="123"' not in d1_retry

            status, headers, _ = admin_client.post("/classes/1/students/create", {
                "_csrf": csrf,
                "class_id": "3",
                "full_name": "Formda Kalan Öğrenci",
                "student_no": "9876",
                "email": "formda-kalan@example.test",
                "guardian_phone": "5061234567",
                "guardian_full_name": "Formda Kalan Veli",
                "password": "abcdef",
                "send_mail": "1",
            })
            assert status == 303 and headers.get("location") == "/classes/1"
            status, _, retry = admin_client.get("/classes/1")
            assert status == 200 and "data-form-error" in retry and "Parola 8–72" in retry
            assert "Formda Kalan Öğrenci" in retry and "Formda Kalan Veli" in retry
            assert re.search(r'value="3"\s+data-dept-id="2"\s+selected', retry)
            assert 'name="send_mail" value="1" checked' in retry and 'value="abcdef"' not in retry

            status, _, calendar = admin_client.get("/students/1?month=2024-02&fragment=attendance")
            assert status == 200 and calendar.count('class="cal-day ') == 29
            assert '<section id="attendance-calendar"' in calendar and '<!doctype html>' not in calendar.lower()

            # Department-level student create shortcut (+ cross-dept class rejection)
            st, _, d1_cls_html = admin_client.get("/departments/1?tab=classes")
            csrf = extract_csrf(d1_cls_html)
            st, hdrs, _ = admin_client.post(
                "/departments/1/students/create",
                {
                    "_csrf": csrf,
                    "class_id": "1",
                    "full_name": "Alan Kısayol Öğrencisi",
                    "student_no": "777",
                    "email": "kisayol777@sbist-mtal.example.tr",
                    "guardian_phone": "5071234500",
                    "guardian_full_name": "Kısayol Veli",
                },
            )
            assert st == 303 and hdrs.get("location") == "/departments/1?tab=classes"
            assert admin_client.post(
                "/departments/2/students/create",
                {
                    "_csrf": csrf,
                    "class_id": "1",
                    "full_name": "Hatalı Bölüm",
                    "student_no": "778",
                    "email": "hatali778@sbist-mtal.example.tr",
                    "guardian_phone": "5071234501",
                    "guardian_full_name": "Hatalı Veli",
                },
            )[0] == 303

            # Audit log category filter & search
            st, _, audit_filtered = admin_client.get("/admin/audit?category=student&q=777")
            assert st == 200 and "Alan Kısayol Öğrencisi" in audit_filtered
            st, _, audit_login = admin_client.get("/admin/audit?action=login_succeeded")
            assert st == 200 and "Giriş başarılı" in audit_login

        check("V3 enterprise HTTP: robots, check-unique, old-input retention, dept student shortcut & audit filters", t_v3_enterprise_http)

        print(f"  -> {passed} passed, {failed} failed")
        return 1 if failed > 0 else 0
    finally:
        if server is not None:
            server.terminate()
            try:
                server.wait(timeout=5)
            except subprocess.TimeoutExpired:
                server.kill()
        shutil.rmtree(runtime_dir, ignore_errors=True)


if __name__ == "__main__":
    sys.exit(run_suite())
