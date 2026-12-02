"""Exercise the actual publishing shell script against a disposable simulated GitHub CLI."""
import json
import os
from pathlib import Path
import shutil
import subprocess
import unittest

import test_release_bundle as fixture

ROOT = Path(__file__).resolve().parents[2]

# No real API/network calls. The executable persists only a test state file.
FAKE_GH = r'''#!/usr/bin/env python3
import json
import os
from pathlib import Path
import shutil
import sys

state_file = Path(os.environ["FAKE_RELEASE_STATE"])
state = json.loads(state_file.read_text())
args = sys.argv[1:]
state["calls"].append(args)
state_file.write_text(json.dumps(state))
tag = "v" + state["version"]
commit = state["commit"]
repo = state["repo"]

def save():
    state_file.write_text(json.dumps(state))

def field(name):
    for index, value in enumerate(args[:-1]):
        if value == "-f" and args[index + 1].startswith(name + "="):
            return args[index + 1].split("=", 1)[1]
    raise AssertionError(name)

if args[0] == "api":
    route = next(value for value in args[1:] if value.startswith("repos/"))
    if route == f"repos/{repo}/git/matching-refs/tags/{tag}":
        print(json.dumps([{"ref": f"refs/tags/{tag}"}] if state["tag"] else []))
    elif route == f"repos/{repo}/releases?per_page=100":
        print(json.dumps([[{"tag_name": tag}] if state["release"] else []]))
    elif route == f"repos/{repo}/branches/main":
        print("b" * 40 if state["change_main"] and state["release"] else commit)
    elif route == f"repos/{repo}/git/refs":
        assert field("ref") == f"refs/tags/{tag}" and field("sha") == commit
        assert not state["tag"]
        state["tag"] = True
        save()
        print("{}")
    elif route == f"repos/{repo}/git/ref/tags/{tag}":
        assert state["tag"]
        print(commit)
    else:
        raise AssertionError(route)
elif args[:2] == ["release", "create"]:
    assert args[2] == tag and state["tag"] and not state["release"]
    assert all(flag in args for flag in ["--verify-tag", "--draft", "--prerelease", "--latest=false"])
    sources = args[3:args.index("--repo")]
    state["uploaded"] = sources
    state["release"] = True
    state["draft"] = True
    save()
elif args[:2] == ["release", "download"]:
    assert state["draft"] and args[2] == tag
    dest = Path(args[args.index("--dir") + 1])
    for source in state["uploaded"]:
        shutil.copyfile(source, dest / Path(source).name)
    if state["corrupt"]:
        (dest / "RELEASE-NOTES.md").write_text("corrupted upload")
elif args[:2] == ["release", "view"]:
    assert state["release"] and args[2] == tag
    query = args[args.index("--jq") + 1]
    if query == ".url":
        print("https://example.test/release/" + tag)
    elif query == ".isDraft and .isPrerelease":
        print(str(state["draft"]).lower())
    elif query == "(.isDraft | not) and .isPrerelease":
        print(str(not state["draft"]).lower())
    else:
        raise AssertionError(query)
elif args[:2] == ["release", "edit"]:
    assert state["draft"] and args[2] == tag
    assert "--draft=false" in args and "--latest=false" in args
    state["draft"] = False
    state["published"] = True
    save()
else:
    raise AssertionError(args)
'''


class PublisherTest(unittest.TestCase):
    def setUp(self):
        candidate = fixture.ReleaseBundleTest()
        candidate.setUp()
        self.addCleanup(candidate.doCleanups)
        self.directory = candidate.directory
        work = self.directory.parent
        self.state_path = work / "state.json"
        binary = work / "bin"
        binary.mkdir()
        gh = binary / "gh"
        gh.write_text(FAKE_GH)
        gh.chmod(0o755)
        self.env = {
            **os.environ,
            "PATH": str(binary) + os.pathsep + os.environ["PATH"],
            "GITHUB_REPOSITORY": fixture.REPO,
            "GITHUB_REF": "refs/heads/main",
            "GITHUB_SHA": fixture.COMMIT,
            "FAKE_RELEASE_STATE": str(self.state_path),
        }

    def run_publisher(self, **overrides):
        state = {
            "version": fixture.VERSION, "repo": fixture.REPO, "commit": fixture.COMMIT,
            "calls": [], "tag": False, "release": False, "draft": False,
            "published": False, "corrupt": False, "change_main": False,
            **overrides,
        }
        self.state_path.write_text(json.dumps(state))
        result = subprocess.run(
            ["bash", "scripts/publish-release.sh", fixture.REPO, fixture.VERSION,
             fixture.COMMIT, str(self.directory)],
            cwd=ROOT, env=self.env, capture_output=True, text=True, timeout=30,
        )
        return result, json.loads(self.state_path.read_text())

    def test_create_draft_verify_then_publish(self):
        result, state = self.run_publisher()
        self.assertEqual(result.returncode, 0, result.stdout + result.stderr)
        self.assertTrue(state["tag"])
        self.assertTrue(state["published"])
        self.assertFalse(state["draft"])
        calls = [call[:2] for call in state["calls"]]
        self.assertLess(calls.index(["release", "download"]), calls.index(["release", "edit"]))

    def test_existing_tag_or_release_aborts_before_mutation(self):
        for overrides in ({"tag": True}, {"release": True, "draft": True}):
            with self.subTest(overrides=overrides):
                result, state = self.run_publisher(**overrides)
                self.assertNotEqual(result.returncode, 0)
                self.assertFalse(state["published"])
                self.assertFalse(any(call[:2] == ["release", "create"] for call in state["calls"]))

    def test_corrupted_draft_is_not_published(self):
        result, state = self.run_publisher(corrupt=True)
        self.assertNotEqual(result.returncode, 0)
        self.assertTrue(state["draft"])
        self.assertFalse(state["published"])

    def test_main_change_after_draft_is_not_published(self):
        result, state = self.run_publisher(change_main=True)
        self.assertNotEqual(result.returncode, 0)
        self.assertTrue(state["draft"])
        self.assertFalse(state["published"])

    def test_non_main_execution_aborts_before_network(self):
        self.env["GITHUB_REF"] = "refs/heads/feature"
        result, state = self.run_publisher()
        self.assertNotEqual(result.returncode, 0)
        self.assertEqual(state["calls"], [])
