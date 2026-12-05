#!/usr/bin/env python3
"""Read-only preflight for two explicitly approved public ChapClick prereleases."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import time
from urllib.error import HTTPError
from urllib.parse import urlsplit
from urllib.request import HTTPRedirectHandler, Request, build_opener

from release_bundle import asset_names, require, validate_identity, verify

REPO = "yekta-kalantary/chapclick-framework"
API = f"https://api.github.com/repos/{REPO}"
DOWNLOAD = f"https://github.com/{REPO}/releases/download/"
CDN_HOSTS = {"release-assets.githubusercontent.com", "objects.githubusercontent.com"}
MAX_ASSET = 32 * 1024 * 1024
MAX_BUNDLE = 64 * 1024 * 1024
API_ATTEMPTS = 3
MAX_API_RETRY_WAIT = 30
API_TOKEN_ENV = "CHAPCLICK_LIVE_API_TOKEN"


def allowed(url, api=False):
    try:
        parts = urlsplit(url)
        if (parts.scheme != "https" or parts.username is not None or parts.password is not None
                or parts.port is not None or parts.fragment):
            return False
    except ValueError:
        return False
    if api:
        return parts.netloc == "api.github.com" and parts.path.startswith(f"/repos/{REPO}/")
    return ((parts.netloc == "github.com" and parts.path.startswith(f"/{REPO}/releases/download/"))
            or parts.netloc in CDN_HOSTS)


class Redirects(HTTPRedirectHandler):
    def __init__(self, api):
        super().__init__()
        self.api = api
        self.hops = 0

    def redirect_request(self, req, fp, code, msg, headers, newurl):
        self.hops += 1
        require(not self.api and self.hops <= 3 and allowed(newurl), "Unexpected release redirect")
        return super().redirect_request(req, fp, code, msg, headers, newurl)


def rate_limit_delay(error, attempt):
    """Retry only explicit API throttling; never shorten a server-mandated wait."""
    if error.code not in (403, 429):
        return None
    headers = error.headers or {}
    retry_after = headers.get("Retry-After")
    exhausted = headers.get("X-RateLimit-Remaining") == "0"
    if error.code == 403 and retry_after is None and not exhausted:
        return None
    delays = [2 ** (attempt + 1)]
    if retry_after is not None:
        if not re.fullmatch(r"[0-9]{1,10}", retry_after):
            return None
        delays.append(int(retry_after))
    if exhausted:
        reset = headers.get("X-RateLimit-Reset", "")
        if not re.fullmatch(r"[0-9]{1,10}", reset):
            return None
        delays.append(max(0, int(reset) - int(time.time()) + 1))
    delay = max(delays)
    return delay if delay <= MAX_API_RETRY_WAIT else None


def fetch(url, limit, api=False):
    require(allowed(url, api), "Unexpected release URL")
    attempts = API_ATTEMPTS if api else 1
    for attempt in range(attempts):
        request = Request(url, headers={"User-Agent": "ChapClick-Live-Acceptance",
                                        "Accept": "application/vnd.github+json" if api else "application/octet-stream"})
        # A step-scoped, read-only credential is for metadata only. Do not forward
        # it on redirects or attach it to public asset/CDN requests.
        token = os.environ.get(API_TOKEN_ENV) if api else None
        if token:
            request.add_unredirected_header("Authorization", "Bearer " + token)
        try:
            with build_opener(Redirects(api)).open(request, timeout=20) as response:
                require(response.status == 200 and allowed(response.geturl(), api), "Unexpected HTTP response")
                body = response.read(limit + 1)
        except HTTPError as error:
            delay = rate_limit_delay(error, attempt) if api and attempt + 1 < attempts else None
            if delay is None:
                raise
            error.close()
            print(f"GitHub metadata API throttled; retrying in {delay}s ({attempt + 2}/{attempts}).")
            time.sleep(delay)
            continue
        require(len(body) <= limit, "Release response exceeds bound")
        return body
    raise RuntimeError("GitHub metadata retry budget exhausted")


def json_api(path):
    result = json.loads(fetch(API + path, 1024 * 1024, api=True))
    require(isinstance(result, dict), "Invalid API object")
    return result


def validate_pair(prior, prior_commit, target, target_commit):
    for version, commit in ((prior, prior_commit), (target, target_commit)):
        validate_identity(version, commit)
        require(re.fullmatch(r"0\.2\.0-alpha\.[1-9][0-9]{0,5}", version) is not None,
                "Invalid updater-supported alpha")
        require(int(version.rsplit(".", 1)[1]) >= 4, "Prior updater must be present")
    require(int(target.rsplit(".", 1)[1]) > int(prior.rsplit(".", 1)[1]), "Target must be newer")
    require(prior_commit != target_commit, "Expected distinct source commits")


def validate_ref(ref, version, commit):
    require(ref.get("ref") == f"refs/tags/v{version}", "Tag identity mismatch")
    obj = ref.get("object")
    require(isinstance(obj, dict) and obj.get("type") == "commit" and obj.get("sha") == commit,
            "Tag does not point directly to approved commit")


def validate_assets(release, version):
    require(release.get("tag_name") == "v" + version and release.get("draft") is False
            and release.get("prerelease") is True and isinstance(release.get("published_at"), str)
            and bool(release["published_at"]), "Not an exact public prerelease")
    expected = set(asset_names(version)) | {"SHA256SUMS"}
    assets = release.get("assets")
    require(isinstance(assets, list) and len(assets) == len(expected), "Unexpected asset count")
    result = {}
    total = 0
    for asset in assets:
        require(isinstance(asset, dict), "Malformed asset")
        name, size, digest = asset.get("name"), asset.get("size"), asset.get("digest")
        require(isinstance(name, str) and name in expected and name not in result, "Unexpected or duplicate asset")
        require(asset.get("state") == "uploaded" and type(size) is int and 0 < size <= MAX_ASSET,
                "Asset is incomplete or too large")
        require(isinstance(digest, str) and re.fullmatch(r"sha256:[a-f0-9]{64}", digest) is not None,
                "Missing API SHA-256 digest")
        url = DOWNLOAD + "v" + version + "/" + name
        require(asset.get("browser_download_url") == url, "Unexpected asset URL")
        total += size
        result[name] = (url, size, digest[7:])
    require(set(result) == expected and total <= MAX_BUNDLE, "Incomplete or oversized bundle")
    return result


def retrieve(version, commit, dest):
    validate_identity(version, commit)
    tag = "/git/ref/tags/v" + version
    release_path = "/releases/tags/v" + version
    validate_ref(json_api(tag), version, commit)
    assets = validate_assets(json_api(release_path), version)
    require(not dest.exists(), "Use a fresh destination")
    dest.mkdir(parents=True)
    for name, (url, size, digest) in sorted(assets.items()):
        body = fetch(url, size)
        require(len(body) == size and hashlib.sha256(body).hexdigest() == digest, "Asset digest/size mismatch: " + name)
        (dest / name).write_bytes(body)
    verify(dest, version, commit)
    validate_ref(json_api(tag), version, commit)
    require(validate_assets(json_api(release_path), version) == assets, "Published release changed during verification")
    print(f"Verified public release {version}, tag commit {commit}, install digest {assets[asset_names(version)[0]][2]}")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("prior")
    parser.add_argument("prior_commit")
    parser.add_argument("target")
    parser.add_argument("target_commit")
    parser.add_argument("directory", type=Path)
    args = parser.parse_args()
    validate_pair(args.prior, args.prior_commit, args.target, args.target_commit)
    require(not args.directory.exists(), "Use a fresh release pair directory")
    args.directory.mkdir()
    retrieve(args.prior, args.prior_commit, args.directory / "prior")
    retrieve(args.target, args.target_commit, args.directory / "target")


if __name__ == "__main__":
    main()
