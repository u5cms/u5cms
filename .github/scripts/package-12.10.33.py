"""Reproduce the u5CMS 12.10.33 distribution from the previous release asset."""

import copy
import hashlib
import subprocess
import sys
import zipfile
from pathlib import Path


PREVIOUS_HASH = "428d0cc493816b3b4b98831c532919417dd3cf60c9896e0fd9891e7a0acd938d"
PACKAGE_HASH = "621a2b89fb8691d229ff9ade54d441053cc3baa63c7b87a897d7b84ffea1a048"
ROOT = "u5CMS_12.10.33/"
EXTRAS = {"config.php", "favicon.ico"}
NEW_NOTE = "docs/release-12.10.33.md"


def blob_id(data):
    return hashlib.sha1(b"blob " + str(len(data)).encode() + b"\0" + data).hexdigest()


def build(repository, revision, previous, output):
    if hashlib.sha256(previous.read_bytes()).hexdigest() != PREVIOUS_HASH:
        raise ValueError("Unexpected previous package")
    tree = subprocess.check_output(["git", "-C", repository, "ls-tree", "-r", "-z", revision])
    blobs = {}
    for entry in tree.rstrip(b"\0").split(b"\0"):
        metadata, name = entry.split(b"\t", 1)
        blobs[name.decode()] = metadata.split()[2].decode()

    def git_file(name):
        return subprocess.check_output(["git", "-C", repository, "show", f"{revision}:{name}"])

    with zipfile.ZipFile(previous) as source, zipfile.ZipFile(output, "w") as dest:
        seen = set()
        for original in source.infolist():
            name = original.filename.removeprefix("u5CMS_12.10.32/")
            info = copy.copy(original)
            info.filename = ROOT + name
            data = source.read(original)
            if not original.is_dir():
                if name not in blobs and name not in EXTRAS:
                    raise ValueError(f"Unexpected previous entry: {name}")
                if name in blobs and blob_id(data) != blobs[name]:
                    data = git_file(name)
                seen.add(name)
            dest.writestr(info, data)
        if blobs.keys() - seen != {NEW_NOTE}:
            raise ValueError("Unexpected source additions")
        # Preserve the metadata of the verified distribution archive.
        note = zipfile.ZipInfo(ROOT + NEW_NOTE, (2026, 12, 3, 5, 24, 52))
        note.compress_type = zipfile.ZIP_DEFLATED
        dest.writestr(note, git_file(NEW_NOTE))

    if hashlib.sha256(output.read_bytes()).hexdigest() != PACKAGE_HASH:
        raise ValueError("Output differs from the verified distribution archive")


if __name__ == "__main__":
    build(sys.argv[1], sys.argv[2], Path(sys.argv[3]), Path(sys.argv[4]))
