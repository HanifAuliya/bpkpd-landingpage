#!/usr/bin/env python3
"""
Rencana sinkronisasi FTP berbasis hash untuk workflow Deploy.

Membandingkan file lokal dengan manifest dari deploy sebelumnya (SHA-256 per file), lalu
menulis skrip lftp yang hanya mengunggah file baru/berubah dan menghapus file yang dulu
diunggah tetapi kini sudah tidak ada. File yang tidak pernah tercatat di manifest
(mis. .env, storage) tidak pernah disentuh.

Pemakaian:
  ftp-plan.py --local DIR --old-manifest FILE --new-manifest FILE --script FILE [--exclude-file FILE]
"""

import argparse
import fnmatch
import hashlib
import os
import sys

MANIFEST_NAME = ".ftp-deploy-manifest"
GLOB_CHARS = set("*?[]")
PARALLEL = 4
CHUNK = 60


def load_patterns(path):
    if not path:
        return []
    with open(path, encoding="utf-8") as handle:
        return [line.strip() for line in handle if line.strip() and not line.lstrip().startswith("#")]


def is_excluded(rel, patterns):
    name = rel.rsplit("/", 1)[-1]
    for pattern in patterns:
        if fnmatch.fnmatchcase(rel, pattern):
            return True
        if pattern.startswith("**/"):
            tail = pattern[3:]
            if fnmatch.fnmatchcase(rel, tail) or fnmatch.fnmatchcase(name, tail):
                return True
    return False


def scan(local, patterns):
    files = {}
    for root, dirs, names in os.walk(local):
        dirs[:] = [d for d in dirs if d not in (".git", "node_modules")]
        for name in names:
            path = os.path.join(root, name)
            rel = os.path.relpath(path, local).replace(os.sep, "/")
            if rel == MANIFEST_NAME or is_excluded(rel, patterns) or os.path.islink(path):
                continue
            digest = hashlib.sha256()
            with open(path, "rb") as handle:
                for block in iter(lambda: handle.read(1 << 20), b""):
                    digest.update(block)
            files[rel] = digest.hexdigest()
    return files


def read_manifest(path):
    entries = {}
    if path and os.path.exists(path):
        with open(path, encoding="utf-8") as handle:
            for line in handle:
                line = line.rstrip("\n")
                if "  " in line:
                    digest, rel = line.split("  ", 1)
                    entries[rel] = digest
    return entries


def quote(value):
    if '"' in value or "\n" in value:
        sys.exit(f"Nama file tidak didukung: {value!r}")
    return '"' + value.replace("\\", "\\\\") + '"'


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--local", required=True)
    parser.add_argument("--old-manifest")
    parser.add_argument("--new-manifest", required=True)
    parser.add_argument("--script", required=True)
    parser.add_argument("--exclude-file")
    args = parser.parse_args()

    current = scan(args.local, load_patterns(args.exclude_file))
    previous = read_manifest(args.old_manifest)

    upload = sorted(rel for rel, digest in current.items() if previous.get(rel) != digest)
    remove = sorted(rel for rel in previous if rel not in current)

    with open(args.new_manifest, "w", encoding="utf-8") as handle:
        for rel in sorted(current):
            handle.write(f"{current[rel]}  {rel}\n")

    lines = []
    # mput -d membuat folder sesuai path; nama yang berisi karakter glob diunggah satu per satu dengan put.
    plain = [rel for rel in upload if not GLOB_CHARS & set(rel)]
    special = [rel for rel in upload if GLOB_CHARS & set(rel)]
    for start in range(0, len(plain), CHUNK):
        chunk = plain[start:start + CHUNK]
        lines.append(f"mput -d -P {PARALLEL} " + " ".join(quote(rel) for rel in chunk))
    for rel in special:
        directory = rel.rsplit("/", 1)[0] if "/" in rel else "."
        lines.append(f"mkdir -p -f {quote(directory)}")
        lines.append(f"put -O {quote(directory)} {quote(rel)}")
    for rel in remove:
        lines.append(f"rm -f {quote(rel)}")

    with open(args.script, "w", encoding="utf-8") as handle:
        handle.write("\n".join(lines) + ("\n" if lines else ""))

    print(f"File lokal: {len(current)} | diunggah: {len(upload)} | dihapus: {len(remove)} | tidak berubah: {len(current) - len(upload)}")


if __name__ == "__main__":
    main()
