#!/usr/bin/env python3
"""Generate and independently verify the release asset contract; no network or publication."""
import argparse
import hashlib
import json
from pathlib import Path
import re
import zipfile

import package_archive

SLUG = "chapclick-framework"
# Stable publication remains gated on Phase 06.2/06.3. Keep old packaging support separate.
VERSION = r"0\.2\.0-alpha\.[1-9][0-9]*"
REPORTS = (
    "BUILD-INFO.json", "BUILD-TOOLS.txt", "DEPENDENCIES.json",
    "THIRD-PARTY-NOTICES.txt", "RELEASE-NOTES.md", "npm-runtime-audit.json",
    "npm-all-audit.json", "composer-audit.json",
)


def require(condition, message):
    if not condition:
        raise ValueError(message)


def validate_identity(version, commit):
    require(bool(re.fullmatch(VERSION, version)), "Only 0.2.0 alpha publication is enabled")
    require(bool(re.fullmatch(r"[a-f0-9]{40}", commit)), "Invalid commit")


def asset_names(version):
    name = f"{SLUG}-{version}"
    return (f"{name}.zip", f"{name}-source.tar.gz", *REPORTS, "update.json")


def file_digest(path):
    with path.open("rb") as stream:
        return hashlib.file_digest(stream, "sha256").hexdigest()


def regular(path):
    return path.is_file() and not path.is_symlink()


def metadata(directory, version, commit):
    validate_identity(version, commit)
    zip_name = asset_names(version)[0]
    archive = directory / zip_name
    require(regular(archive), "Missing install ZIP")
    package_archive.verify(archive)
    with zipfile.ZipFile(archive) as source:
        info = source.read(f"{SLUG}/BUILD-INFO.json")
        require(info == (directory / "BUILD-INFO.json").read_bytes(), "External build provenance differs")
        for path, name in (
            ("dist/DEPENDENCIES.json", "DEPENDENCIES.json"),
            ("dist/THIRD-PARTY-NOTICES.txt", "THIRD-PARTY-NOTICES.txt"),
            ("RELEASE-NOTES.md", "RELEASE-NOTES.md"),
        ):
            require(source.read(f"{SLUG}/{path}") == (directory / name).read_bytes(),
                    f"External {name} differs from ZIP")
    build = json.loads(info)
    require(build.get("version") == version and build.get("commit") == commit, "Wrong built version/commit")
    return {
        "format": 1,
        "slug": SLUG,
        "tag": "v" + version,
        "version": version,
        "channel": "prerelease",
        "commit": commit,
        "requiresPhp": "8.3",
        "requiresWordPress": "6.9",
        "asset": {"name": zip_name, "size": archive.stat().st_size, "sha256": file_digest(archive)},
    }


def checksums(directory, version):
    return "".join(f"{file_digest(directory / name)}  {name}\n" for name in sorted(asset_names(version)))


def verify(directory, version, commit):
    validate_identity(version, commit)
    expected = set(asset_names(version)) | {"SHA256SUMS"}
    require({p.name for p in directory.iterdir()} == expected, "Unexpected or missing release assets")
    require(all(regular(directory / name) for name in expected), "Non-regular release asset")
    require((directory / "SHA256SUMS").read_text(encoding="utf-8") == checksums(directory, version),
            "Release checksums differ")
    require(json.loads((directory / "update.json").read_text()) == metadata(directory, version, commit),
            "Update metadata differs from verified package")
    print(f"Verified release bundle {version} at {commit}")


def prepare(directory, version, commit):
    validate_identity(version, commit)
    expected = set(asset_names(version)) - {"update.json"}
    require({p.name for p in directory.iterdir()} <= expected | {"SHA256SUMS", "update.json"},
            "Unexpected candidate assets")
    require(all(regular(directory / name) for name in expected), "Incomplete candidate")
    for name in ("update.json", "SHA256SUMS"):
        path = directory / name
        require(not path.is_symlink() and (not path.exists() or regular(path)), "Unsafe generated asset path")
    data = metadata(directory, version, commit)
    (directory / "update.json").write_text(json.dumps(data, indent=2, sort_keys=True) + "\n")
    (directory / "SHA256SUMS").write_text(checksums(directory, version))
    verify(directory, version, commit)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("command", choices=["prepare", "verify"])
    parser.add_argument("directory", type=Path)
    parser.add_argument("version")
    parser.add_argument("commit")
    args = parser.parse_args()
    (prepare if args.command == "prepare" else verify)(args.directory, args.version, args.commit)


if __name__ == "__main__":
    main()
