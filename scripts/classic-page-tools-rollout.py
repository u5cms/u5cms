#!/usr/bin/env python3
"""Install only the classic control addendum, retaining each site's core prefix."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import stat
import tempfile

BEGIN = b"/* u5CMS classic page tools: BEGIN (v1) */"
END = b"/* u5CMS classic page tools: END */"


def sha(data):
    return hashlib.sha256(data).hexdigest()


def addendum(source):
    if source.count(BEGIN) != 1 or source.count(END) != 1:
        raise ValueError("The release source must contain exactly one complete addendum")
    start = source.index(BEGIN)
    finish = source.index(END, start) + len(END)
    return source[start:finish]


def updated(before, block):
    if BEGIN in before or END in before:
        if before.count(BEGIN) != 1 or before.count(END) != 1:
            raise ValueError("Ambiguous existing addendum; source retained")
        start = before.index(BEGIN)
        finish = before.index(END, start) + len(END)
        return before[:start] + block + before[finish:]
    return before + b"\n;\n" + block + b"\n"


def atomic_write(target, data, metadata):
    descriptor, temporary = tempfile.mkstemp(prefix=".u5-page-tools-", dir=str(target.parent))
    try:
        with os.fdopen(descriptor, "wb") as output:
            output.write(data)
            output.flush()
            os.fsync(output.fileno())
        os.chmod(temporary, stat.S_IMODE(metadata.st_mode))
        if hasattr(os, "chown"):
            current = os.stat(temporary)
            if (current.st_uid, current.st_gid) != (metadata.st_uid, metadata.st_gid):
                os.chown(temporary, metadata.st_uid, metadata.st_gid)
        os.replace(temporary, target)
    finally:
        if os.path.exists(temporary):
            os.unlink(temporary)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--source", type=Path, required=True)
    parser.add_argument("--site-root", type=Path, action="append", required=True)
    parser.add_argument("--backup-dir", type=Path, required=True)
    parser.add_argument("--apply", action="store_true")
    args = parser.parse_args()
    block = addendum(args.source.read_bytes())
    plans = []
    seen = set()
    # Preflight every source before changing any source.
    for root in args.site_root:
        root = root.resolve()
        if os.path.commonpath([str(args.backup_dir.resolve()), str(root)]) == str(root):
            raise ValueError("Choose a backup directory outside every site root")
        target = root / "js/u5_scripts.js"
        if not target.is_file():
            raise ValueError("No installed core script: " + str(target))
        if target.is_symlink():
            raise ValueError("Review the shared core script before deployment: " + str(target))
        if target in seen:
            continue
        seen.add(target)
        before = target.read_bytes()
        after = updated(before, block)
        plans.append((target, before, after, target.stat()))
    if args.apply:
        args.backup_dir.mkdir(mode=0o700, parents=True, exist_ok=True)
        for target, before, after, metadata in plans:
            backup = args.backup_dir / (sha(str(target).encode()) + ".before.js")
            if before != after and backup.exists() and backup.read_bytes() != before:
                raise ValueError("Conflicting backup; all sources retained: " + str(target))
    manifest = []
    for target, before, after, metadata in plans:
        entry = {"path": str(target), "before": sha(before), "after": sha(after), "changed": before != after}
        manifest.append(entry)
        if not args.apply or before == after:
            continue
        backup = args.backup_dir / (sha(str(target).encode()) + ".before.js")
        if not backup.exists():
            descriptor = os.open(backup, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
            with os.fdopen(descriptor, "wb") as output:
                output.write(before)
        if target.read_bytes() != before:
            raise ValueError("Concurrent edit detected; source retained: " + str(target))
        atomic_write(target, after, metadata)
        if target.read_bytes() != after:
            raise ValueError("Source verification failed: " + str(target))
    result = {"applied": args.apply, "addendum_sha256": sha(block), "sites": manifest}
    if args.apply:
        destination = args.backup_dir / "manifest.json"
        if destination.exists():
            destination = args.backup_dir / "repeat-manifest.json"
        destination.write_text(json.dumps(result, indent=2) + "\n")
        os.chmod(destination, 0o600)
    print(json.dumps(result, indent=2))


if __name__ == "__main__":
    main()
