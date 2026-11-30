#!/usr/bin/env python3
import datetime
import http.server
import json
import os
import re
import socketserver
import subprocess
import urllib.parse

SOCKET = "/srv/dbapp/run/janus-recovery/helper.sock"
SOURCE = "/etc/krb5.keytab"
TARGET = "/etc/nginx/db-webapp-http.keytab"
PRINCIPAL = "HTTP/db-webapp.topsnet-ads.tops.net@TOPSNET-ADS.TOPS.NET"
DOMAIN = "topsnet-ads.tops.net"
ALLOWED_GROUPS = {
    "db-webapp-users",
    "db-webapp-rechnungstool",
    "db-webapp-admins",
}


def run(args, timeout=8):
    return subprocess.run(args, capture_output=True, text=True, timeout=timeout, check=False)


def max_kvno(path):
    if not os.path.isfile(path):
        return None
    result = run(["/usr/bin/klist", "-k", path])
    if result.returncode != 0:
        return None
    found = []
    for line in result.stdout.splitlines():
        if PRINCIPAL not in line:
            continue
        match = re.match(r"\s*(\d+)\s+", line)
        if match:
            found.append(int(match.group(1)))
    return max(found) if found else None


def file_time(path):
    if not os.path.isfile(path):
        return None
    ts = os.path.getmtime(path)
    return datetime.datetime.fromtimestamp(ts).astimezone().strftime("%d.%m.%Y %H:%M:%S %Z")


def unit_state(unit):
    result = run(["/usr/bin/systemctl", "is-active", unit])
    return result.stdout.strip() or "unknown"


def unit_enabled(unit):
    result = run(["/usr/bin/systemctl", "is-enabled", unit])
    return result.stdout.strip() or "unknown"


def timer_next():
    result = run([
        "/usr/bin/systemctl", "list-timers",
        "nginx-http-keytab-sync.timer", "--all", "--no-pager", "--no-legend"
    ])
    if result.returncode != 0:
        return None
    line = result.stdout.strip()
    if not line:
        return None
    parts = line.split()
    return " ".join(parts[:4]) if len(parts) >= 4 else line


def nginx_config():
    result = run(["/usr/sbin/nginx", "-t"])
    return "ok" if result.returncode == 0 else "fehler"


def authz_user(username):
    principal = username if "@" in username else f"{username}@{DOMAIN}"
    result = run(["/usr/bin/id", "-nG", principal], timeout=5)
    if result.returncode != 0:
        return {"found": False, "groups": []}
    groups = []
    for item in result.stdout.split():
        lowered = item.lower()
        short = lowered.split("@", 1)[0]
        if short in ALLOWED_GROUPS:
            groups.append(short)
    return {"found": True, "groups": sorted(set(groups))}


class Handler(http.server.BaseHTTPRequestHandler):
    server_version = "janus-recovery-helper/1.0"

    def _json(self, status, payload):
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.send_header("Cache-Control", "no-store")
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        parsed = urllib.parse.urlparse(self.path)
        if parsed.path == "/status":
            self._json(200, {
                "principal": PRINCIPAL,
                "source_kvno": max_kvno(SOURCE),
                "nginx_kvno": max_kvno(TARGET),
                "source_mtime": file_time(SOURCE),
                "nginx_mtime": file_time(TARGET),
                "nginx": unit_state("nginx.service"),
                "sssd": unit_state("sssd.service"),
                "authz_helper": unit_state("db-webapp-authz.service"),
                "sync_timer": unit_state("nginx-http-keytab-sync.timer"),
                "sync_timer_enabled": unit_enabled("nginx-http-keytab-sync.timer"),
                "nginx_config": nginx_config(),
                "timer_next": timer_next(),
                "hostname": os.uname().nodename,
                "time": datetime.datetime.now().astimezone().strftime("%d.%m.%Y %H:%M:%S %Z"),
            })
            return

        if parsed.path == "/authz":
            params = urllib.parse.parse_qs(parsed.query)
            username = (params.get("user") or [""])[0]
            if not re.fullmatch(r"[A-Za-z0-9._-]{1,64}", username):
                self._json(400, {"message": "Ungültiger Benutzername."})
                return
            self._json(200, authz_user(username))
            return

        self._json(404, {"message": "Nicht gefunden."})

    def do_POST(self):
        parsed = urllib.parse.urlparse(self.path)

        if parsed.path == "/sync":
            result = run(["/usr/local/sbin/update-nginx-http-keytab"], timeout=20)
            if result.returncode != 0:
                self._json(500, {
                    "message": "Keytab-Synchronisierung fehlgeschlagen.",
                    "output": (result.stdout + result.stderr)[-4000:],
                })
                return
            self._json(200, {
                "message": "HTTP-Keytab synchronisiert und nginx geprüft.",
                "source_kvno": max_kvno(SOURCE),
                "nginx_kvno": max_kvno(TARGET),
                "output": (result.stdout + result.stderr)[-4000:],
            })
            return

        if parsed.path == "/nginx-reload":
            test = run(["/usr/sbin/nginx", "-t"])
            if test.returncode != 0:
                self._json(500, {
                    "message": "nginx-Konfiguration ist fehlerhaft; Reload wurde nicht ausgeführt.",
                    "output": (test.stdout + test.stderr)[-4000:],
                })
                return
            reload_result = run(["/usr/bin/systemctl", "reload", "nginx.service"])
            if reload_result.returncode != 0:
                self._json(500, {
                    "message": "nginx konnte nicht neu geladen werden.",
                    "output": (reload_result.stdout + reload_result.stderr)[-4000:],
                })
                return
            self._json(200, {"message": "nginx-Konfiguration ist gültig und nginx wurde neu geladen."})
            return

        self._json(404, {"message": "Nicht gefunden."})

    def log_message(self, fmt, *args):
        return


class UnixHTTPServer(socketserver.UnixStreamServer):
    allow_reuse_address = True


if __name__ == "__main__":
    os.makedirs(os.path.dirname(SOCKET), mode=0o750, exist_ok=True)
    try:
        os.unlink(SOCKET)
    except FileNotFoundError:
        pass

    server = UnixHTTPServer(SOCKET, Handler)
    os.chmod(SOCKET, 0o660)

    import grp
    gid = grp.getgrnam("www-data").gr_gid
    os.chown(SOCKET, 0, gid)

    server.serve_forever()
