import hashlib
import importlib.util
import json
import os
from pathlib import Path
import tempfile
import unittest
import zipfile

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location("package_archive", ROOT / "scripts/package_archive.py")
pack = importlib.util.module_from_spec(spec)
spec.loader.exec_module(pack)


class PackageArchiveTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        self.stage = self.root / "stage"
        self.stage.mkdir()
        data = {name: b"fixture" for name in pack.REQUIRED}
        data.update({
            "chapclick-framework.php": b"<?php\n/**\n * Version: 0.1.0-rc.1\n * Requires PHP: 8.3\n * Requires at least: 6.9\n * License: GPL-2.0-or-later\n * Update URI: false\n * Text Domain: chapclick-framework\n */\n",
            "BUILD-INFO.json": json.dumps({"commit": "a" * 40, "version": "0.1.0-rc.1", "phpApi": "1.1.0"}).encode(),
            "composer.lock": b'{"packages":[]}',
            "vendor/composer/installed.json": b'{"packages":[],"dev":false}',
            "dist/DEPENDENCIES.json": b'{"packages":[{"license":"MIT","notices":[{"name":"LICENSE"}]}]}',
            "dist/manifest.json": b'{"resources/admin/main.tsx":{"isEntry":true,"file":"assets/main.js","css":["assets/main.css"]}}',
            "dist/assets/main.js": b"console.log('fixture');",
            "dist/assets/main.css": b".fixture {}",
            "src/Example.php": b"<?php",
        })
        for name, value in data.items():
            dest = self.stage / name
            dest.parent.mkdir(parents=True, exist_ok=True)
            dest.write_bytes(value)
        self.archive = self.root / "one.zip"

    def test_equal_archives_with_different_fs_metadata(self):
        pack.create(self.stage, self.archive, 1700000000)
        os.utime(self.stage / "src/Example.php", (1800000000, 1800000000))
        (self.stage / "src/Example.php").chmod(0o700)
        second = self.root / "two.zip"
        pack.create(self.stage, second, 1700000000)
        self.assertEqual(self.archive.read_bytes(), second.read_bytes())

    def test_forbidden_staging_paths(self):
        (self.stage / ".env").write_text("fixture")
        with self.assertRaises(ValueError):
            pack.create(self.stage, self.archive, 1700000000)

    def test_symlink_rejected(self):
        (self.stage / "src/link.php").symlink_to(self.stage / "src/Example.php")
        with self.assertRaises(ValueError):
            pack.create(self.stage, self.archive, 1700000000)

    def test_missing_manifest_asset(self):
        (self.stage / "dist/assets/main.js").unlink()
        with self.assertRaisesRegex(ValueError, "Asset manifest"):
            pack.create(self.stage, self.archive, 1700000000)

    def test_unexpected_composer_package_rejected(self):
        (self.stage / "composer.lock").write_text('{"packages":[{"name":"example/extra"}]}')
        with self.assertRaisesRegex(ValueError, "PHP runtime"):
            pack.create(self.stage, self.archive, 1700000000)

    def test_header_mismatch_rejected(self):
        p = self.stage / "chapclick-framework.php"
        p.write_text(p.read_text().replace("Update URI: false", "Update URI: https://wordpress.org/plugins/chapclick-framework/"))
        with self.assertRaisesRegex(ValueError, "plugin header"):
            pack.create(self.stage, self.archive, 1700000000)

    def test_expansion_version_and_api_metadata(self):
        header = self.stage / "chapclick-framework.php"
        header.write_text(header.read_text().replace("0.1.0-rc.1", "0.2.0-alpha.1"))
        info = self.stage / "BUILD-INFO.json"
        build = json.loads(info.read_text())
        build["version"] = "0.2.0-alpha.1"
        info.write_text(json.dumps(build))
        with self.assertRaisesRegex(ValueError, "Unexpected PHP API"):
            pack.create(self.stage, self.archive, 1700000000)
        build["phpApi"] = "1.2.0"
        info.write_text(json.dumps(build))
        pack.create(self.stage, self.archive, 1700000000)
        header.write_text(header.read_text().replace("0.2.0-alpha.1", "0.2.0-alpha.2"))
        build["version"] = "0.2.0-alpha.2"
        info.write_text(json.dumps(build))
        with self.assertRaisesRegex(ValueError, "Unexpected PHP API"):
            pack.create(self.stage, self.archive, 1700000000)
        build["phpApi"] = "1.3.0"
        info.write_text(json.dumps(build))
        pack.create(self.stage, self.archive, 1700000000)

    def test_alpha_9_hotfix_requires_exact_api_and_header(self):
        header = self.stage / "chapclick-framework.php"
        header.write_text(header.read_text().replace("0.1.0-rc.1", "0.2.0-alpha.9").replace("Update URI: false", "Update URI: https://github.com/yekta-kalantary/chapclick-framework"))
        info = self.stage / "BUILD-INFO.json"
        build = json.loads(info.read_text())
        build.update(version="0.2.0-alpha.9", phpApi="1.5.0")
        info.write_text(json.dumps(build))
        pack.create(self.stage, self.archive, 1700000000)
        build["phpApi"] = "1.6.0"
        info.write_text(json.dumps(build))
        with self.assertRaisesRegex(ValueError, "Unexpected PHP API"):
            pack.create(self.stage, self.archive, 1700000000)
        header.write_text(header.read_text().replace("0.2.0-alpha.9", "0.2.0-alpha.10"))
        build.update(version="0.2.0-alpha.10", phpApi="1.6.0")
        info.write_text(json.dumps(build))
        pack.create(self.stage, self.archive, 1700000000)
        build["phpApi"] = "1.5.0"
        info.write_text(json.dumps(build))
        with self.assertRaisesRegex(ValueError, "Unexpected PHP API"):
            pack.create(self.stage, self.archive, 1700000000)
        build.update(version="0.2.0-alpha.11", phpApi="1.6.0")
        info.write_text(json.dumps(build))
        with self.assertRaisesRegex(ValueError, "Unexpected release version"):
            pack.create(self.stage, self.archive, 1700000000)

    def test_tampering_rejected(self):
        pack.create(self.stage, self.archive, 1700000000)
        altered = self.root / "altered.zip"
        with zipfile.ZipFile(self.archive) as source, zipfile.ZipFile(altered, "w") as dest:
            for info in source.infolist():
                data = source.read(info)
                if info.filename.endswith("/src/Example.php"):
                    data += b" // altered"
                dest.writestr(info, data)
        with self.assertRaisesRegex(ValueError, "manifest mismatch"):
            pack.verify(altered)

    def test_traversal_and_duplicate_members_rejected(self):
        for name in ["../src/Example.php", "src/../Example.php", "/src/Example.php", "src//Example.php", "src\\Example.php"]:
            self.assertFalse(pack.valid_name(name))
        pack.create(self.stage, self.archive, 1700000000)
        with zipfile.ZipFile(self.archive, "a") as z:
            info = z.getinfo(pack.ROOT + "/src/Example.php")
            z.writestr(info, b"duplicate")
        with self.assertRaisesRegex(ValueError, "Invalid archive entry"):
            pack.verify(self.archive)
