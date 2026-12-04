#!/usr/bin/env python3
"""Scan all reachable Git blobs for accidentally committed secrets/artifacts.

Only reports commit and path; detected values are never printed.
"""

from __future__ import annotations

import re
import subprocess
import sys


def git(*args: str) -> bytes:
    result = subprocess.run(["git", *args], check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    return result.stdout


FORBIDDEN_PATH = re.compile(
    r"(^|/)(\.env(?:\.[^/]*)?|vendor|node_modules|\.git)(/|$)|"
    r"(^|/)(?:private|id)_.*\.(?:pem|key)$|"
    r"(^|/)[^/]+\.(?:pem|key|p12|pfx|sqlite|sqlite3|db|dump|bak|log|zip)$",
    re.IGNORECASE,
)
ALLOWED_ENV = {".env.example"}
SECRET_PATTERNS = [
    re.compile(rb"-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----"),
    re.compile(rb"\bAKIA[0-9A-Z]{16}\b"),
    re.compile(rb"\b(?:ghp|github_pat|glpat|xox[baprs])_[A-Za-z0-9_-]{20,}\b"),
    re.compile(rb"\bsk-[A-Za-z0-9_-]{24,}\b"),
    re.compile(rb"(?i)\b(api[_-]?key|access[_-]?token|client[_-]?secret|merchant[_-]?id|db_password|mail_password)[ \t]*[:=][ \t]*[\"']?[A-Za-z0-9_+/=-]{20,}"),
]


def main() -> int:
    commits = git("rev-list", "--all").decode("ascii").splitlines()
    seen_blobs: set[str] = set()
    findings: set[tuple[str, str, str]] = set()
    for commit in commits:
        tree = git("ls-tree", "-r", "-z", "--full-tree", commit)
        for entry in tree.split(b"\0"):
            if not entry:
                continue
            header, raw_path = entry.split(b"\t", 1)
            _mode, kind, blob = header.decode("ascii").split()
            path = raw_path.decode("utf-8", "replace").replace("\\", "/")
            if path.rsplit("/", 1)[-1].lower() not in ALLOWED_ENV and FORBIDDEN_PATH.search(path):
                findings.add((commit[:12], path, "forbidden path"))
            if kind != "blob" or blob in seen_blobs:
                continue
            seen_blobs.add(blob)
            content = git("cat-file", "blob", blob)
            if b"\0" in content[:8192]:
                continue
            for pattern_number, pattern in enumerate(SECRET_PATTERNS, start=1):
                match = pattern.search(content)
                if match:
                    key_label = match.group(1).decode("ascii", "replace") if pattern_number == 5 else ""
                    findings.add((commit[:12], path, f"credential pattern {pattern_number} {key_label}"))
                    break

    index_paths = []
    if "--index" in sys.argv:
        index_paths = [path for path in git("diff", "--cached", "--name-only", "-z").split(b"\0") if path]
        for raw_path in index_paths:
            if not raw_path:
                continue
            path = raw_path.decode("utf-8", "replace").replace("\\", "/")
            if path.rsplit("/", 1)[-1].lower() not in ALLOWED_ENV and FORBIDDEN_PATH.search(path):
                findings.add(("INDEX", path, "forbidden path"))
            try:
                content = git("show", f":{path}")
            except subprocess.CalledProcessError:
                continue
            if b"\0" not in content[:8192]:
                for pattern_number, pattern in enumerate(SECRET_PATTERNS, start=1):
                    match = pattern.search(content)
                    if match:
                        key_label = match.group(1).decode("ascii", "replace") if pattern_number == 5 else ""
                        findings.add(("INDEX", path, f"credential pattern {pattern_number} {key_label}"))
                        break

    if findings:
        for commit, path, reason in sorted(findings):
            print(f"FINDING {reason}: {commit} {path}")
        print(f"History scan found {len(findings)} finding(s); values suppressed.")
        return 1
    suffix = f", {len(index_paths)} staged paths" if "--index" in sys.argv else ""
    print(f"History scan passed: {len(commits)} commits, {len(seen_blobs)} unique text/binary blobs{suffix}; no forbidden paths or recognized credentials.")
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except subprocess.CalledProcessError as error:
        print(f"Git history scan failed while running git ({error.returncode}).", file=sys.stderr)
        raise SystemExit(2)
