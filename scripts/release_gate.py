#!/usr/bin/env python3
"""Read-only selection of the exact tested main-branch release candidate."""
import argparse
import json
import os
from pathlib import Path
import re
import subprocess
import tempfile
import zipfile

from release_bundle import asset_names, require, validate_identity, verify

ARTIFACT = "chapclick-release-candidate"
WORKFLOWS = ("foundation.yml", "compatibility.yml")


def gh_json(*args):
    return json.loads(subprocess.check_output(["gh", "api", *args], text=True))


def validate_run(run, repo, commit):
    require(run.get("head_sha") == commit and run.get("head_branch") == "main",
            "CI run is not for the approved main commit")
    require((run.get("head_repository") or {}).get("full_name") == repo, "CI repository mismatch")
    require(run.get("event") == "push" and run.get("status") == "completed" and
            run.get("conclusion") == "success", "Latest main push CI is not successful")
    require(type(run.get("id")) is int and run["id"] > 0, "Invalid run identifier")
    return run["id"]


def select_artifact(items):
    matches = [item for item in items if item.get("name") == ARTIFACT]
    require(len(matches) == 1 and matches[0].get("expired") is False,
            "Expected one unexpired tested candidate artifact")
    require(type(matches[0].get("id")) is int and matches[0]["id"] > 0, "Invalid artifact identifier")
    return matches[0]["id"]


def check_main(repo, commit):
    require(os.environ.get("GITHUB_REF") == "refs/heads/main", "Run from main only")
    require(os.environ.get("GITHUB_SHA") == commit, "Dispatch commit differs from approved commit")
    require(gh_json(f"repos/{repo}/branches/main")["commit"]["sha"] == commit, "main has advanced")


def unpack_artifact(archive, directory, version):
    expected = set(asset_names(version)) | {"SHA256SUMS"}
    with zipfile.ZipFile(archive) as source:
        entries = source.infolist()
        require(len(entries) == len(expected) and {e.filename for e in entries} == expected,
                "Unexpected or duplicate CI artifact entries")
        require(sum(e.file_size for e in entries) <= 64 * 1024 * 1024,
                "CI artifact exceeds extraction limit")
        directory.mkdir()
        for entry in entries:
            # Write only known plain basenames, never extract archive paths or attributes.
            (directory / entry.filename).write_bytes(source.read(entry))


def retrieve(repo, version, commit, directory):
    validate_identity(version, commit)
    require(bool(re.fullmatch(r"[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+", repo)), "Invalid repository")
    check_main(repo, commit)
    runs = []
    for workflow in WORKFLOWS:
        data = gh_json(f"repos/{repo}/actions/workflows/{workflow}/runs",
                       "-X", "GET", "-f", "branch=main", "-f", f"head_sha={commit}",
                       "-f", "event=push", "-F", "per_page=1")
        require(bool(data["workflow_runs"]), f"No main push CI for {workflow}")
        runs.append(validate_run(data["workflow_runs"][0], repo, commit))
    data = gh_json(f"repos/{repo}/actions/runs/{runs[0]}/artifacts", "-X", "GET", "-F", "per_page=100")
    require(data["total_count"] <= 100, "Unexpected artifact count")
    artifact = select_artifact(data["artifacts"])
    require(not directory.exists(), "Use a fresh download directory")
    with tempfile.TemporaryDirectory() as work:
        archive = Path(work) / "artifact.zip"
        with archive.open("wb") as stream:
            subprocess.run(["gh", "api", f"repos/{repo}/actions/artifacts/{artifact}/zip"],
                           stdout=stream, check=True, timeout=180)
        require(archive.stat().st_size <= 64 * 1024 * 1024, "CI artifact exceeds download limit")
        unpack_artifact(archive, directory, version)
    verify(directory, version, commit)
    check_main(repo, commit)
    print(f"Verified CI runs {runs}, artifact {artifact}; no repository writes performed")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("repo")
    parser.add_argument("version")
    parser.add_argument("commit")
    parser.add_argument("directory", type=Path)
    args = parser.parse_args()
    retrieve(args.repo, args.version, args.commit, args.directory)


if __name__ == "__main__":
    main()
