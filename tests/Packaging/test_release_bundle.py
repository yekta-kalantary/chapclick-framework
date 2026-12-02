import json
from pathlib import Path
import sys
import tempfile
import unittest
import zipfile
from unittest.mock import patch

import test_package_archive as fixtures

sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "scripts"))
import release_bundle as bundle
import release_gate as gate


VERSION = "0.2.0-alpha.3"
COMMIT = "a" * 40
REPO = "example/chapclick-framework"


class ReleaseBundleTest(unittest.TestCase):
    def setUp(self):
        # Reuse the real package verifier's minimal valid install fixture.
        fixture = fixtures.PackageArchiveTest()
        fixture.setUp()
        self.addCleanup(fixture.doCleanups)
        self.directory = fixture.root / "candidate"
        self.directory.mkdir()
        stage = fixture.stage
        header = stage / "chapclick-framework.php"
        header.write_text(header.read_text().replace("0.1.0-rc.1", VERSION))
        info = stage / "BUILD-INFO.json"
        info.write_text(json.dumps({"version": VERSION, "commit": COMMIT, "phpApi": "1.3.0"}))
        for name in bundle.asset_names(VERSION):
            if name.endswith(".zip") or name == "update.json":
                continue
            (self.directory / name).write_bytes(b"fixture")
        for path, name in (
            ("BUILD-INFO.json", "BUILD-INFO.json"),
            ("dist/DEPENDENCIES.json", "DEPENDENCIES.json"),
            ("dist/THIRD-PARTY-NOTICES.txt", "THIRD-PARTY-NOTICES.txt"),
            ("RELEASE-NOTES.md", "RELEASE-NOTES.md"),
        ):
            (self.directory / name).write_bytes((stage / path).read_bytes())
        self.archive = self.directory / bundle.asset_names(VERSION)[0]
        fixtures.pack.create(stage, self.archive, 1700000000)
        bundle.prepare(self.directory, VERSION, COMMIT)

    def test_metadata_derived_from_install_zip(self):
        data = json.loads((self.directory / "update.json").read_text())
        self.assertEqual(data["tag"], "v" + VERSION)
        self.assertEqual(data["channel"], "prerelease")
        self.assertEqual(data["asset"]["name"], self.archive.name)
        self.assertEqual(data["asset"]["size"], self.archive.stat().st_size)
        self.assertEqual(data["asset"]["sha256"], bundle.file_digest(self.archive))
        bundle.verify(self.directory, VERSION, COMMIT)

    def test_unexpected_and_missing_assets(self):
        extra = self.directory / ".env"
        extra.write_text("fixture")
        with self.assertRaisesRegex(ValueError, "Unexpected or missing"):
            bundle.verify(self.directory, VERSION, COMMIT)
        extra.unlink()
        (self.directory / "BUILD-TOOLS.txt").unlink()
        with self.assertRaisesRegex(ValueError, "Unexpected or missing"):
            bundle.verify(self.directory, VERSION, COMMIT)

    def test_tampered_asset_and_metadata_even_with_new_checksums(self):
        path = self.directory / "update.json"
        data = json.loads(path.read_text())
        data["asset"]["sha256"] = "0" * 64
        path.write_text(json.dumps(data))
        with self.assertRaisesRegex(ValueError, "checksums"):
            bundle.verify(self.directory, VERSION, COMMIT)
        (self.directory / "SHA256SUMS").write_text(bundle.checksums(self.directory, VERSION))
        with self.assertRaisesRegex(ValueError, "Update metadata"):
            bundle.verify(self.directory, VERSION, COMMIT)

    def test_reject_wrong_commit_and_stable_version(self):
        with self.assertRaisesRegex(ValueError, "Wrong built version/commit"):
            bundle.verify(self.directory, VERSION, "b" * 40)
        with self.assertRaisesRegex(ValueError, "alpha publication"):
            bundle.verify(self.directory, "0.2.0", COMMIT)

    def test_external_report_differs_even_with_new_checksums(self):
        (self.directory / "RELEASE-NOTES.md").write_text("different")
        (self.directory / "SHA256SUMS").write_text(bundle.checksums(self.directory, VERSION))
        with self.assertRaisesRegex(ValueError, "External RELEASE-NOTES"):
            bundle.verify(self.directory, VERSION, COMMIT)

    def test_extract_exact_artifact_entries(self):
        archive = self.directory.parent / "artifact.zip"
        with zipfile.ZipFile(archive, "w") as output:
            for path in self.directory.iterdir():
                output.write(path, path.name)
        dest = self.directory.parent / "download"
        gate.unpack_artifact(archive, dest, VERSION)
        bundle.verify(dest, VERSION, COMMIT)
        with zipfile.ZipFile(archive, "a") as output:
            output.writestr("../escape", "bad")
        with self.assertRaisesRegex(ValueError, "Unexpected or duplicate"):
            gate.unpack_artifact(archive, self.directory.parent / "bad", VERSION)


class ReleaseGateTest(unittest.TestCase):
    def valid_run(self):
        return {"head_sha": COMMIT, "head_branch": "main", "head_repository": {"full_name": REPO},
                "event": "push", "status": "completed", "conclusion": "success", "id": 123}

    def test_run_must_match_exact_successful_main_push(self):
        self.assertEqual(gate.validate_run(self.valid_run(), REPO, COMMIT), 123)
        for field, value in (("head_sha", "b" * 40), ("head_branch", "feature"),
                             ("head_repository", {"full_name": "other/repo"}), ("event", "pull_request"),
                             ("status", "in_progress"), ("conclusion", "failure"), ("id", True)):
            run = self.valid_run()
            run[field] = value
            with self.subTest(field=field), self.assertRaises(ValueError):
                gate.validate_run(run, REPO, COMMIT)

    def test_only_one_unexpired_candidate(self):
        good = {"name": gate.ARTIFACT, "expired": False, "id": 45}
        self.assertEqual(gate.select_artifact([good]), 45)
        for items in ([], [good, good], [{**good, "expired": True}], [{**good, "id": 0}]):
            with self.subTest(items=items), self.assertRaises(ValueError):
                gate.select_artifact(items)

    def test_main_movement_and_non_main_dispatch_rejected(self):
        with patch.dict("os.environ", {"GITHUB_REF": "refs/heads/main", "GITHUB_SHA": COMMIT}), \
                patch.object(gate, "gh_json", return_value={"commit": {"sha": COMMIT}}):
            gate.check_main(REPO, COMMIT)
        with patch.dict("os.environ", {"GITHUB_REF": "refs/heads/main", "GITHUB_SHA": COMMIT}), \
                patch.object(gate, "gh_json", return_value={"commit": {"sha": "b" * 40}}):
            with self.assertRaisesRegex(ValueError, "main has advanced"):
                gate.check_main(REPO, COMMIT)
        with patch.dict("os.environ", {"GITHUB_REF": "refs/heads/feature", "GITHUB_SHA": COMMIT}):
            with self.assertRaisesRegex(ValueError, "main only"):
                gate.check_main(REPO, COMMIT)
