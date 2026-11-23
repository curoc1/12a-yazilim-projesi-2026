#!/usr/bin/env python3
"""Actual PHP/SQLite HTTP acceptance on a new synthetic, loopback-only instance.

Native: python3 tests/http_smoke.py --mode native --php /absolute/php-wrapper
Docker: python3 tests/http_smoke.py --mode docker
No shell interpolation, package installation, production writes or fixed passwords.
"""
from __future__ import annotations

import argparse
import csv
import http.cookiejar
import io
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import socket
import sqlite3
import subprocess
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from html.parser import HTMLParser


ROOT = Path(__file__).resolve().parent.parent


class FormParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.csrf = None

    def handle_starttag(self, tag, attrs):
        attributes = dict(attrs)
        if tag == "input" and attributes.get("name") == "_csrf":
            self.csrf = attributes.get("value")


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, request, fp, code, message, headers, newurl):
        return None


class Client:
    def __init__(self, base):
        self.base = base
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(
            urllib.request.ProxyHandler({}),
            urllib.request.HTTPCookieProcessor(self.jar), NoRedirect()
        )

    def request(self, path, data=None):
        encoded = None if data is None else urllib.parse.urlencode(data).encode()
        request = urllib.request.Request(self.base + path, data=encoded)
        try:
            response = self.opener.open(request, timeout=10)
        except urllib.error.HTTPError as error:
            response = error
        with response:
            return response.status, response.read().decode("utf-8-sig"), response.headers

    def token(self, path="/"):
        code, body, _ = self.request(path)
        require(code == 200, "Cannot read form token")
        parser = FormParser()
        parser.feed(body)
        require(parser.csrf is not None, "Form lacks CSRF protection")
        return parser.csrf

    def post(self, path, data, expected=303):
        payload = dict(data)
        payload["_csrf"] = self.token()
        response = self.request(path, payload)
        require(response[0] == expected, f"{path}: expected {expected}, got {response[0]}")
        return response

    def login(self, username, password):
        token = self.token("/login")
        previous = self.session_id()
        code, _, headers = self.request("/login", {"identifier": username, "password": password, "_csrf": token})
        require(code == 303, f"Login status was {code}")
        require(self.session_id() != previous, "Login did not regenerate session ID")
        require("HttpOnly" in headers.get("Set-Cookie", ""), "Session cookie lacks HttpOnly")
        require("SameSite=Lax" in headers.get("Set-Cookie", ""), "Session cookie lacks SameSite")
        require(self.request("/")[0] == 200, "Authenticated dashboard unavailable")

    def session_id(self):
        return next((cookie.value for cookie in self.jar if cookie.name == "sts_session"), None)


def require(condition, message):
    if not condition:
        raise AssertionError(message)


class Server:
    def __init__(self, options, directory):
        self.options = options
        self.directory = directory
        self.identifier = "sts-http-" + secrets.token_hex(6)
        self.container = self.identifier
        self.network = self.identifier + "-net"
        self.network_created = False
        self.container_started = False
        self.process = None
        self.log = None
        self.env = os.environ.copy()
        self.env.update({"STS_DATA_DIR": str(directory), "STS_LOCK_ATTEMPTS": "10", "STS_LOCK_SECONDS": "600", "STS_IDLE_SECONDS": "900", "STS_COOKIE_SECURE": "0", "STS_SHOW_ILLUSTRATIVE_GRADE": "0"})
        with socket.socket() as temporary:
            temporary.bind(("127.0.0.1", 0))
            self.port = temporary.getsockname()[1]
        self.base = f"http://127.0.0.1:{self.port}"

    def docker_args(self):
        relative = self.directory.relative_to(ROOT).as_posix()
        return ["/usr/bin/docker", "run", "--pull", "never", "--rm", "--read-only", "--cap-drop", "ALL", "--security-opt", "no-new-privileges", "--user", f"{os.getuid()}:{os.getgid()}", "--mount", f"type=bind,source={ROOT},target=/app", "--workdir", "/app", "--env", f"STS_DATA_DIR=/app/{relative}", "--env", "STS_LOCK_ATTEMPTS=10", "--env", "STS_LOCK_SECONDS=600", "--env", "STS_IDLE_SECONDS=900", "--env", "STS_COOKIE_SECURE=0", "--env", "STS_SHOW_ILLUSTRATIVE_GRADE=0", "--env", f"TMPDIR=/app/{relative}"]

    def fixture(self):
        if self.options.mode == "native":
            command = [self.options.php, "tests/http_fixture.php"]
        else:
            command = self.docker_args() + ["--network", "none", self.options.image, "php", "tests/http_fixture.php"]
        completed = subprocess.run(command, cwd=ROOT, env=self.env, capture_output=True, timeout=60)
        require(completed.returncode == 0, "PHP HTTP fixture failed; runtime may be unavailable (no fixture secrets logged)")
        try:
            fixture = json.loads(completed.stdout)
        except (json.JSONDecodeError, UnicodeDecodeError) as error:
            raise RuntimeError("Fixture returned invalid private JSON") from error
        require(set(fixture) == {"username", "password"}, "Unexpected fixture payload")
        return fixture

    def start(self):
        self.log = (self.directory / "php-server.log").open("ab")
        if self.options.mode == "native":
            command = [self.options.php, "-S", f"127.0.0.1:{self.port}", "-t", "public", "public/router.php"]
        else:
            created = subprocess.run(["/usr/bin/docker", "network", "create", self.network], capture_output=True, timeout=20)
            require(created.returncode == 0, "Isolated Docker test network unavailable")
            self.network_created = True
            command = self.docker_args() + ["--name", self.container, "--network", self.network, "--publish", f"127.0.0.1:{self.port}:8080", self.options.image, "php", "-S", "0.0.0.0:8080", "-t", "public", "public/router.php"]
            self.container_started = True
        self.process = subprocess.Popen(command, cwd=ROOT, env=self.env, stdout=self.log, stderr=self.log)
        for _ in range(100):
            require(self.process.poll() is None, "PHP HTTP process exited during startup")
            try:
                if Client(self.base).request("/health")[0] == 200:
                    return
            except (urllib.error.URLError, ConnectionError):
                pass
            time.sleep(0.1)
        raise RuntimeError("PHP HTTP listener did not become ready")

    def stop(self):
        if self.container_started:
            subprocess.run(["/usr/bin/docker", "stop", "--time", "2", self.container], capture_output=True, timeout=10)
            self.container_started = False
        if self.process is not None:
            if self.process.poll() is None:
                self.process.terminate()
                try:
                    self.process.wait(timeout=5)
                except subprocess.TimeoutExpired:
                    self.process.kill()
                    self.process.wait(timeout=5)
            self.process = None
        if self.log is not None:
            self.log.close()
            self.log = None
        if self.network_created:
            subprocess.run(["/usr/bin/docker", "network", "rm", self.network], capture_output=True, timeout=10)
            self.network_created = False


def run(options):
    directory = ROOT / "runtime" / "tests" / ("http-" + secrets.token_hex(6))
    directory.mkdir(parents=True, mode=0o700)
    server = Server(options, directory)
    count = 0

    def passed(name):
        nonlocal count
        count += 1
        print("PASS " + name, flush=True)

    def row(sql, args=()):
        with sqlite3.connect(directory / "sts.sqlite") as connection:
            connection.row_factory = sqlite3.Row
            result = connection.execute(sql, args).fetchone()
            require(result is not None, "Expected synthetic database row missing")
            return dict(result)

    try:
        fixture = server.fixture()
        server.start()
        anonymous = Client(server.base)
        require(anonymous.request("/")[0] == 303, "Anonymous dashboard should redirect")
        token = anonymous.token("/login")
        require(anonymous.request("/login", {"identifier": fixture["username"], "password": fixture["password"]})[0] == 403, "Login without CSRF accepted")
        admin = Client(server.base)
        admin.login(fixture["username"], fixture["password"])
        require(admin.request("/register")[0] == 404, "Unexpected public registration route")
        passed("real login, session regeneration, cookie attributes and login CSRF")
        # Real HTTP lock counter; advance only this synthetic account's stored deadline.
        locked = Client(server.base)
        for attempt in range(1, 11):
            csrf = locked.token("/login")
            code, _, _ = locked.request("/login", {"identifier": fixture["username"], "password": secrets.token_hex(20), "_csrf": csrf})
            require(code == (423 if attempt == 10 else 401), "HTTP failed-attempt policy mismatch")
        csrf = locked.token("/login")
        require(locked.request("/login", {"identifier": fixture["username"], "password": fixture["password"], "_csrf": csrf})[0] == 423, "Correct password bypassed lock")
        lock = row("SELECT failed_attempts, locked_until FROM users WHERE username=?", (fixture["username"],))
        require(lock["failed_attempts"] == 10 and 590 <= lock["locked_until"] - int(time.time()) <= 600, "HTTP lock duration mismatch")
        with sqlite3.connect(directory / "sts.sqlite") as connection:
            connection.execute("UPDATE users SET locked_until=? WHERE username=?", (int(time.time()) - 1, fixture["username"]))
        locked.login(fixture["username"], fixture["password"])
        require(row("SELECT failed_attempts FROM users WHERE username=?", (fixture["username"],))["failed_attempts"] == 0, "HTTP login did not clear expired counter")
        passed("ten real HTTP failures, 600-second lock and simulated deadline expiry")


        accounts = {}
        roles = {"teacher": "teachers", "workplace": "officials", "student": "students", "guardian": "guardians"}
        for cohort in (1, 2):
            for role in roles:
                name = role + str(cohort)
                password = secrets.token_hex(20)
                username = "http_" + name
                payload = {"role": role, "username": username, "email": name + "@http.invalid", "password": password, "full_name": "HTTP " + name, "student_no": "HTTP00" + str(cohort), "class_name": "12/A" if cohort == 1 else "12/B", "department": "Computing", "phone": ""}
                admin.post("/admin/users/create", payload)
                user = row("SELECT id, password_hash, role FROM users WHERE username = ?", (username,))
                require(user["password_hash"] != password and user["role"] == role, "Invalid persisted account")
                profile = row(f"SELECT id FROM {roles[role]} WHERE user_id = ?", (user["id"],))
                client = Client(server.base)
                client.login(username if cohort == 1 else payload["email"], password)
                accounts[name] = {"id": user["id"], "profile": profile["id"], "password": password, "username": username, "client": client}
        before = row("SELECT count(*) AS n FROM users")["n"]
        admin.post("/admin/users/create", payload, expected=409)
        require(row("SELECT count(*) AS n FROM users")["n"] == before, "Duplicate account left partial data")
        require(admin.request("/admin")[0] == 200, "Admin management missing")
        passed("admin HTTP account/profile creation, all five roles and duplicate rejection")

        admin.post("/admin/terms/create", {"name": "HTTP 2026–2027", "start_date": "2026-09-01", "end_date": "2027-06-30"})
        term = row("SELECT id FROM terms WHERE name = ?", ("HTTP 2026–2027",))["id"]
        internships = {}
        workplaces = {}
        for cohort in (1, 2):
            workplace_name = "=1+1 HTTP Workplace" if cohort == 1 else "Unrelated HTTP Workplace"
            admin.post("/admin/workplaces/create", {"name": workplace_name, "address": "Synthetic", "sector": "Computing", "phone": ""})
            workplace = row("SELECT id FROM workplaces WHERE name = ?", (workplace_name,))["id"]
            workplaces[cohort] = workplace
            admin.post("/admin/links/official", {"workplace_id": workplace, "user_id": accounts["workplace" + str(cohort)]["id"]})
            admin.post("/admin/links/guardian", {"guardian_id": accounts["guardian" + str(cohort)]["profile"], "student_id": accounts["student" + str(cohort)]["profile"]})
            admin.post("/admin/internships/create", {"student_id": accounts["student" + str(cohort)]["profile"], "teacher_id": accounts["teacher" + str(cohort)]["profile"], "workplace_id": workplace, "term_id": term, "start_date": "2026-09-01", "end_date": "2027-06-30"})
            internships[cohort] = row("SELECT id FROM internships WHERE workplace_id = ?", (workplace,))["id"]
        own = "/internships/" + str(internships[1])
        other = "/internships/" + str(internships[2])
        for role in roles:
            client = accounts[role + "1"]["client"]
            require(client.request(own)[0] == 200, "Own internship denied")
            code, body, _ = client.request(other)
            require(code == 403 and "Unrelated HTTP Workplace" not in body, "Wrong-cohort detail leaked")
        student = accounts["student1"]["client"]
        teacher = accounts["teacher1"]["client"]
        official = accounts["workplace1"]["client"]
        guardian = accounts["guardian1"]["client"]
        require(student.request("/admin")[0] == 403, "Student accessed admin")
        require(student.request("/")[0] == 200, "403 incorrectly logged student out")
        passed("admin placement/link workflows and server-side ownership across five roles")

        attendance = {"date": "2026-10-05", "status": "absent", "note": '<script>alert("synthetic")</script>'}
        initial = row("SELECT count(*) AS n FROM attendance")["n"]
        require(official.request(own + "/attendance", attendance)[0] == 403, "Missing CSRF accepted")
        require(official.request(own + "/attendance", {**attendance, "_csrf": "wrong-token"})[0] == 403, "Wrong CSRF accepted")
        require(row("SELECT count(*) AS n FROM attendance")["n"] == initial, "CSRF rejection still wrote attendance")
        student.post(own + "/attendance", attendance, expected=403)
        official.post(other + "/attendance", attendance, expected=403)
        official.post(own + "/attendance", attendance)
        official.post(own + "/attendance", attendance, expected=409)
        require(row("SELECT count(*) AS n FROM attendance")["n"] == initial + 1, "Duplicate attendance persisted")
        code, body, _ = student.request(own)
        require(code == 200 and '<script>alert("synthetic")</script>' not in body and "&lt;script&gt;" in body, "Attendance XSS output not escaped")
        official.post(own + "/attendance", {"date": "2026-02-30", "status": "present", "note": "invalid"}, expected=422)
        official.post(own + "/attendance", {"date": "2026-10-06", "status": "unknown", "note": "invalid"}, expected=422)
        saved = row("SELECT * FROM attendance WHERE internship_id = ?", (internships[1],))
        official.post(own + "/attendance", {"id": saved["id"], "version": saved["version"], "date": saved["date"], "status": "absent", "note": attendance["note"]})
        official.post(own + "/attendance", {"id": saved["id"], "version": saved["version"], "date": saved["date"], "status": "present", "note": "stale"}, expected=409)
        passed("manual attendance persists, duplicate/stale/invalid writes fail, CSRF and escaped markup")

        student.post(own + "/weekly", {"week_start": "2026-10-05", "body": "HTTP synthetic weekly report"})
        def weekly():
            return row("SELECT id, version, state FROM weekly_reports WHERE internship_id = ?", (internships[1],))
        report = weekly()
        teacher.post(own + "/weekly/transition", {**report, "action": "approve"}, expected=409)
        student.post(own + "/weekly/transition", {**report, "action": "submit"})
        require(weekly()["state"] == "submitted", "Report not submitted")
        accounts["teacher2"]["client"].post(own + "/weekly/transition", {**weekly(), "action": "approve"}, expected=403)
        teacher.post(own + "/weekly/transition", {**weekly(), "action": "correction", "feedback": "Explain synthetic task"})
        require(weekly()["state"] == "correction_requested", "Correction not persisted")
        student.post(own + "/weekly", {**weekly(), "week_start": "2026-10-05", "body": "Corrected HTTP synthetic report"})
        student.post(own + "/weekly/transition", {**weekly(), "action": "submit"})
        teacher.post(own + "/weekly/transition", {**weekly(), "action": "approve"})
        require(weekly()["state"] == "approved", "Approval not persisted")
        student.post(own + "/weekly", {**weekly(), "week_start": "2026-10-05", "body": "Illegal edit"}, expected=409)
        passed("weekly draft, submit, correction, resubmit, approval and illegal transitions")

        teacher.post(own + "/visits", {"date": "2026-10-06", "note": "Synthetic private visit observation"})
        accounts["teacher2"]["client"].post(own + "/visits", {"date": "2026-10-06", "note": "Denied"}, expected=403)
        student.post(own + "/evaluations", {"kind": "student", "score": "75", "note": "Synthetic workplace evaluation"})
        official.post(own + "/evaluations", {"kind": "workplace", "score": "80", "note": "Synthetic student evaluation"})
        teacher.post(own + "/evaluations", {"kind": "teacher", "score": "90", "note": "Synthetic school assessment"})
        student.post(own + "/evaluations", {"kind": "teacher", "score": "99", "note": "Impersonation"}, expected=403)
        code, student_detail, _ = student.request(own)
        require(code == 200 and "Değerlendirmeyi güncelle" in student_detail, "Student evaluation edit form missing from rendered HTML")
        require("HTTP001" in student_detail and "12/A" in student_detail and "Stajlarıma dön" in student_detail, "Student dossier metadata or back link missing")
        student_eval = row("SELECT id, version FROM evaluations WHERE internship_id = ? AND kind = 'student'", (internships[1],))
        student.post(own + "/evaluations", {"id": student_eval["id"], "version": student_eval["version"], "kind": "student", "score": "82", "note": "Updated synthetic workplace evaluation"})
        require(row("SELECT score FROM evaluations WHERE id = ?", (student_eval["id"],))["score"] == 82.0, "Student evaluation edit did not persist")
        teacher.post(own + "/risk", {"note": "Human reviewed recorded absence"})
        guardian_body = guardian.request(own)[1]
        for private in ("Corrected HTTP synthetic report", "Synthetic private visit observation", "Synthetic school assessment", "Human reviewed recorded absence", "HTTP001"):
            require(private not in guardian_body, "Guardian saw detailed private record")
        code, err_body, _ = guardian.request(own + "/visits", {"date": "2026-10-06", "note": "Denied", "_csrf": guardian.token(own)})
        require(code == 403 and f'href="{own}"' in err_body, "Contextual internship return link missing on error page")
        passed("teacher visit, mutual evaluations, human risk review and guardian read-only summary")

        code, teacher_reports_html, _ = teacher.request("/reports")
        require(code == 200 and '<select name="student_id">' in teacher_reports_html and "HTTP student1" in teacher_reports_html and "HTTP student2" not in teacher_reports_html, "Reports page missing scoped student select dropdown")
        code, css_body, _ = teacher.request("/assets/app.css")
        for selector in (".sr-only", ".error", ".positive", ".placement-grid", ".card-heading", ".section-nav", ".notification"):
            require(selector in css_body, f"Missing CSS rule {selector} in app.css")
        code, exported, headers = teacher.request("/reports.csv?from=2026-10-05&to=2026-10-05")
        require(code == 200 and "text/csv" in headers.get("Content-Type", ""), "CSV export unavailable")
        parsed = list(csv.reader(io.StringIO(exported)))
        require(len(parsed) == 2, "Teacher CSV returned wrong student count")
        require("HTTP student1" in exported and "HTTP student2" not in exported, "CSV ownership leak")
        require("'=1+1 HTTP Workplace" in exported, "CSV formula cell unprotected")
        require(guardian.request("/reports.csv")[0] == 403, "Guardian exported details")
        require(student.request("/reports.csv")[0] == 403, "Student exported details")
        require(official.request("/reports.csv")[0] == 403, "Official exported details")
        forged = teacher.request("/reports.csv?student_id=" + str(accounts["student2"]["profile"]))[1]
        require("HTTP student2" not in forged, "Forged CSV filter bypassed ownership")
        passed("real CSV scope, filters, content type and spreadsheet formula protection")

        notification = row("SELECT id FROM notifications WHERE user_id = ? AND internship_id = ? ORDER BY id LIMIT 1", (accounts["guardian1"]["id"], internships[1]))
        accounts["guardian2"]["client"].post("/notifications/read", notification, expected=403)
        guardian.post("/notifications/read", notification)
        require(row("SELECT read_at FROM notifications WHERE id = ?", (notification["id"],))["read_at"] is not None, "Notification mark-read did not persist")
        admin.post("/admin/links/guardian/remove", {"guardian_id": accounts["guardian1"]["profile"], "student_id": accounts["student1"]["profile"]})
        require(guardian.request(own)[0] == 403, "Removed guardian link retained access")
        guardian.post("/notifications/read", notification, expected=403)
        admin.post("/admin/links/guardian", {"guardian_id": accounts["guardian1"]["profile"], "student_id": accounts["student1"]["profile"]})
        passed("workflow notifications, owned mark-read and current guardian relationship enforcement")

        admin.post("/admin/archive", {"entity": "internship", "id": internships[1], "archived": "1"})
        official.post(own + "/attendance", {"date": "2026-10-06", "status": "present", "note": "Archived"}, expected=409)
        require(student.request(own)[0] == 200, "Archived history disappeared")
        require(row("SELECT count(*) AS n FROM weekly_reports")["n"] == 1, "Archive deleted history")
        admin.post("/admin/archive", {"entity": "internship", "id": internships[1], "archived": "0"})
        code, audit_body, _ = admin.request("/admin/audit")
        require(code == 200 and fixture["username"] in audit_body, "Audit UI unavailable or missing actor username")
        audit = row("SELECT count(*) AS n FROM audit_logs")["n"]
        require(audit > 15, "Critical operations lack audit history")
        passed("archive/restoration and persistent audit history")

        session_id = student.session_id()
        require(session_id is not None and re.fullmatch(r"[A-Za-z0-9,-]+", session_id), "Unsafe synthetic session id")
        session_file = directory / "sessions" / ("sess_" + session_id)
        session_data = session_file.read_text()
        aged, replacements = re.subn(r"last_activity\|i:[0-9]+;", "last_activity|i:" + str(int(time.time()) - 901) + ";", session_data)
        require(replacements == 1, "Synthetic session format changed; idle test cannot run")
        session_file.write_text(aged)
        require(student.request("/")[0] == 303, "900-second inactivity did not expire session")
        require(row("SELECT active, archived_at FROM users WHERE id = ?", (accounts["student1"]["id"],))["active"] == 1, "Inactivity disabled account")
        student.login(accounts["student1"]["username"], accounts["student1"]["password"])
        replacement_password = secrets.token_hex(20)
        admin.post("/admin/users/reset", {"id": accounts["student1"]["id"], "password": replacement_password})
        require(student.request("/")[0] == 303, "Password reset did not revoke old session")
        student.login(accounts["student1"]["username"], replacement_password)
        student.post("/logout", {})
        require(student.request("/")[0] == 303, "Logout retained authenticated session")
        passed("default inactivity expiry with aged synthetic session, reset revocation and logout")

        for path in ("/runtime/tests/", "/bootstrap.php", "/config.php", "/migrations/001_initial.sql", "/../runtime/app/sts.sqlite"):
            code, body, _ = admin.request(path)
            require(code in (403, 404), "Private file path reachable")
            require("CREATE TABLE" not in body and "<?php" not in body and "SQLite format" not in body, "Private source or DB leaked")
        require(admin.request("/reports?from=invalid")[0] == 422, "Invalid date filter accepted")
        server.stop()
        server.start()
        persisted = Client(server.base)
        persisted.login(fixture["username"], fixture["password"])
        require(persisted.request(own)[0] == 200, "Restart lost internship")
        require(weekly()["state"] == "approved", "Restart lost report state")
        require(row("SELECT count(*) AS n FROM audit_logs")["n"] >= audit, "Restart lost audit history")
        with sqlite3.connect(directory / "sts.sqlite") as connection:
            require(connection.execute("PRAGMA integrity_check").fetchone()[0] == "ok", "SQLite integrity failed")
            require(connection.execute("PRAGMA foreign_key_check").fetchall() == [], "Foreign key integrity failed")
        passed("private files denied, real PHP restart persistence and database integrity")
        server.stop()
        shutil.rmtree(directory, ignore_errors=True)
        print(f"RESULT {count} HTTP scenarios passed; synthetic runtime directory cleaned")
        return 0
    finally:
        server.stop()


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--mode", choices=("native", "docker"), default="docker")
    parser.add_argument("--php", default=str(ROOT / "bin" / "php"))
    parser.add_argument("--image", default=json.loads((ROOT / "config/runtime.json").read_text())["image"])
    options = parser.parse_args()
    try:
        return run(options)
    except (AssertionError, OSError, RuntimeError, subprocess.SubprocessError, urllib.error.URLError, sqlite3.Error) as error:
        # Never include captured fixture output, credentials, cookies or POST bodies.
        print(f"FAIL HTTP acceptance: {type(error).__name__}: {error}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
