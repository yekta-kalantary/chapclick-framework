#!/usr/bin/env python3
"""Deterministic, fail-closed install ZIP for the current no-PHP-runtime-deps product."""
import argparse
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import re
import stat
import time
import zipfile

ROOT = "chapclick-framework"
REQUIRED = {
    "chapclick-framework.php", "composer.json", "composer.lock", "LICENSE",
    "README.md", "RELEASE-NOTES.md", "BUILD-INFO.json",
    "dist/manifest.json", "dist/THIRD-PARTY-NOTICES.txt", "dist/DEPENDENCIES.json",
    "third-party/shadcn/LICENSE.md", "vendor/autoload.php",
    "vendor/composer/installed.json", "vendor/composer/LICENSE",
}
ROOT_FILES = REQUIRED | {"MANIFEST.sha256"}
COMPOSER_FILES = {
    "ClassLoader.php", "InstalledVersions.php", "LICENSE", "installed.json", "installed.php",
    "autoload_real.php", "autoload_namespaces.php", "autoload_classmap.php",
    "autoload_psr4.php", "autoload_static.php", "platform_check.php",
}
MAX_TOTAL = 20 * 1024 * 1024
MAX_FILES = 1000


def allowed(name):
    if name in ROOT_FILES:
        return True
    if re.fullmatch(r"src/(?:[A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php", name):
        return True
    if re.fullmatch(r"dist/assets/[A-Za-z0-9_-][A-Za-z0-9._-]*\.(?:js|css)", name):
        return True
    if name.startswith("vendor/composer/"):
        return name.removeprefix("vendor/composer/") in COMPOSER_FILES
    if name == "third-party/shadcn/README.md":
        return True
    return bool(re.fullmatch(r"third-party/npm/(?:@[A-Za-z0-9_-]+/)?[A-Za-z0-9_.-]+/[0-9][A-Za-z0-9.+-]*/(?:LICENSE|SOURCE\.txt)", name))


def valid_name(name):
    path = PurePosixPath(name)
    return (
        not path.is_absolute() and "\\" not in name
        and not any(part in {"", ".", ".."} for part in name.split("/"))
        and str(path) == name and allowed(name)
    )


def digest(data):
    return hashlib.sha256(data).hexdigest()


def manifest(contents):
    return "".join(f"{digest(contents[name])}  {name}\n" for name in sorted(contents)).encode()


def validate(contents):
    if not REQUIRED.issubset(contents):
        raise ValueError(f"Missing required files: {sorted(REQUIRED - contents.keys())}")
    if len(contents) > MAX_FILES or sum(map(len, contents.values())) > MAX_TOTAL:
        raise ValueError("Install archive size/count limit exceeded")
    for name in contents:
        if not valid_name(name):
            raise ValueError(f"Unexpected install path: {name}")
    if not any(n.startswith("src/") for n in contents):
        raise ValueError("Missing PHP source")
    build = json.loads(contents["BUILD-INFO.json"])
    if not re.fullmatch(r"(?:0\.1\.0(?:-rc\.[1-9][0-9]*)?|0\.2\.0-alpha\.(?:[123456789]|10))", build["version"]):
        raise ValueError("Unexpected release version")
    expected_api = {"0.2.0-alpha.1": "1.2.0", "0.2.0-alpha.2": "1.3.0", "0.2.0-alpha.3": "1.3.0", "0.2.0-alpha.4": "1.3.0", "0.2.0-alpha.5": "1.3.0", "0.2.0-alpha.6": "1.3.0", "0.2.0-alpha.7": "1.4.0", "0.2.0-alpha.8": "1.5.0", "0.2.0-alpha.9": "1.5.0", "0.2.0-alpha.10": "1.6.0"}.get(build["version"], "1.1.0")
    if build.get("phpApi") != expected_api:
        raise ValueError("Unexpected PHP API version in provenance")
    if not re.fullmatch(r"[a-f0-9]{40}", build["commit"]):
        raise ValueError("Missing exact source commit")
    header = contents["chapclick-framework.php"].decode()
    for field, value in {
        "Version": build["version"], "Requires PHP": "8.3", "Requires at least": "6.9",
        "License": "GPL-2.0-or-later",
        "Update URI": "https://github.com/yekta-kalantary/chapclick-framework" if build["version"] in {"0.2.0-alpha.4", "0.2.0-alpha.5", "0.2.0-alpha.6", "0.2.0-alpha.7", "0.2.0-alpha.8", "0.2.0-alpha.9", "0.2.0-alpha.10"} else "false",
        "Text Domain": ROOT,
    }.items():
        if not re.search(r"(?m)^\s*\*\s*" + re.escape(field) + r":\s*" + re.escape(value) + r"\s*$", header):
            raise ValueError(f"Invalid plugin header: {field}")
    if json.loads(contents["composer.lock"])["packages"]:
        raise ValueError("New PHP runtime packages require an explicit distribution/license review")
    installed = json.loads(contents["vendor/composer/installed.json"])
    if installed["packages"] or installed["dev"]:
        raise ValueError("Unexpected installed PHP dependencies")
    if not contents["vendor/composer/LICENSE"].strip() or not contents["dist/THIRD-PARTY-NOTICES.txt"].strip():
        raise ValueError("Missing license text")
    dependencies = json.loads(contents["dist/DEPENDENCIES.json"])
    if not dependencies["packages"]:
        raise ValueError("Missing frontend dependency inventory")
    for package in dependencies["packages"]:
        if package["license"] not in {"MIT", "ISC", "0BSD", "BSD-2-Clause", "BSD-3-Clause"} or not package["notices"]:
            raise ValueError("Unreviewed dependency/license")
    assets = json.loads(contents["dist/manifest.json"])
    if not assets.get("resources/admin/main.tsx", {}).get("isEntry"):
        raise ValueError("Missing Vite entry")
    referenced = set()
    for chunk in assets.values():
        for path in [chunk["file"], *chunk.get("css", []), *chunk.get("assets", [])]:
            referenced.add("dist/" + path)
        for key in [*chunk.get("imports", []), *chunk.get("dynamicImports", [])]:
            if key not in assets:
                raise ValueError("Broken Vite manifest reference")
    actual = {name for name in contents if name.startswith("dist/assets/")}
    if referenced != actual or not any(n.endswith(".js") for n in actual) or not any(n.endswith(".css") for n in actual):
        raise ValueError("Asset manifest/archive mismatch")


def read_stage(stage):
    contents = {}
    for path in sorted(stage.rglob("*")):
        if path.is_symlink() or not (path.is_dir() or path.is_file()):
            raise ValueError(f"Non-regular staging entry: {path.name}")
        if path.is_dir():
            continue
        name = path.relative_to(stage).as_posix()
        if not valid_name(name) or name == "MANIFEST.sha256":
            raise ValueError(f"Unexpected staging path: {name}")
        if path.stat().st_size > MAX_TOTAL:
            raise ValueError("Oversized staging file")
        contents[name] = path.read_bytes()
    validate(contents)
    return contents


def create(stage, archive, epoch):
    contents = read_stage(stage)
    contents["MANIFEST.sha256"] = manifest(contents)
    stamp = time.gmtime(epoch)[:6]
    with zipfile.ZipFile(archive, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as output:
        for name in sorted(contents):
            info = zipfile.ZipInfo(ROOT + "/" + name, stamp)
            info.create_system = 3
            info.external_attr = (stat.S_IFREG | 0o644) << 16
            output.writestr(info, contents[name], compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)
    verify(archive)


def verify(archive):
    contents = {}
    with zipfile.ZipFile(archive) as source:
        entries = source.infolist()
        if len(entries) > MAX_FILES or sum(e.file_size for e in entries) > MAX_TOTAL:
            raise ValueError("Archive size/count limit exceeded")
        for entry in entries:
            if not entry.filename.startswith(ROOT + "/"):
                raise ValueError("Unexpected archive root")
            name = entry.filename[len(ROOT) + 1:]
            if not valid_name(name) or name in contents or not stat.S_ISREG(entry.external_attr >> 16):
                raise ValueError(f"Invalid archive entry: {name}")
            contents[name] = source.read(entry)
    expected = contents.pop("MANIFEST.sha256", None)
    if expected != manifest(contents):
        raise ValueError("File manifest mismatch")
    validate(contents)
    print(f"Verified {len(contents)} install files and SHA-256 manifest: {archive.name}")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    sub = parser.add_subparsers(dest="command", required=True)
    pack = sub.add_parser("create")
    pack.add_argument("stage", type=Path)
    pack.add_argument("archive", type=Path)
    check = sub.add_parser("verify")
    check.add_argument("archive", type=Path)
    args = parser.parse_args()
    if args.command == "create":
        epoch = int(os.environ["SOURCE_DATE_EPOCH"])
        if not 315532800 <= epoch <= 4354819199:
            raise ValueError("SOURCE_DATE_EPOCH outside ZIP timestamp range")
        create(args.stage, args.archive, epoch)
    else:
        verify(args.archive)


if __name__ == "__main__":
    main()
