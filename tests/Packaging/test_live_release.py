import copy
import hashlib
from io import BytesIO
import os
from pathlib import Path
import sys
import tempfile
import unittest
from unittest.mock import MagicMock, patch
from urllib.error import HTTPError

sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "scripts"))
import live_release as live
import release_bundle as bundle

PRIOR = "0.2.0-alpha.5"
TARGET = "0.2.0-alpha.6"
COMMIT = "a" * 40


def release(version=TARGET):
    assets = []
    for name in (*bundle.asset_names(version), "SHA256SUMS"):
        body = name.encode()
        assets.append({"name": name, "size": len(body), "digest": "sha256:" + hashlib.sha256(body).hexdigest(),
                       "state": "uploaded", "browser_download_url": live.DOWNLOAD + "v" + version + "/" + name})
    return {"tag_name": "v" + version, "draft": False, "prerelease": True,
            "published_at": "2026-12-03T00:00:00Z", "assets": assets}


class LiveReleaseTest(unittest.TestCase):
    def test_pair_requires_newer_supported_alpha_and_distinct_commits(self):
        live.validate_pair(PRIOR, COMMIT, TARGET, "b" * 40)
        for prior, target, sha in ((TARGET, PRIOR, "b" * 40), (PRIOR, PRIOR, "b" * 40),
                                   ("0.2.0-alpha.3", TARGET, "b" * 40), (PRIOR, "0.2.0", "b" * 40),
                                   (PRIOR, TARGET, COMMIT), (PRIOR, TARGET, "bad")):
            with self.subTest(prior=prior, target=target, sha=sha), self.assertRaises(ValueError):
                live.validate_pair(prior, COMMIT, target, sha)

    def test_exact_lightweight_tag(self):
        ref = {"ref": "refs/tags/v" + TARGET, "object": {"type": "commit", "sha": COMMIT}}
        live.validate_ref(ref, TARGET, COMMIT)
        for obj in (None, [], {"type": "tag", "sha": COMMIT}, {"type": "commit", "sha": "b" * 40}):
            with self.subTest(obj=obj), self.assertRaises(ValueError):
                live.validate_ref({**ref, "object": obj}, TARGET, COMMIT)

    def test_release_and_exact_assets(self):
        original = release()
        self.assertEqual(len(live.validate_assets(original, TARGET)), len(bundle.asset_names(TARGET)) + 1)
        for field, value in (("draft", True), ("prerelease", False), ("published_at", None), ("tag_name", "v" + PRIOR)):
            with self.subTest(field=field), self.assertRaises(ValueError):
                live.validate_assets({**original, field: value}, TARGET)
        for field, value in (("digest", None), ("size", True), ("size", live.MAX_ASSET + 1), ("state", "new"),
                             ("browser_download_url", "https://example.invalid/package.zip"), ("name", "../evil")):
            invalid = copy.deepcopy(original)
            invalid["assets"][0][field] = value
            with self.subTest(field=field), self.assertRaises(ValueError):
                live.validate_assets(invalid, TARGET)
        for assets in (original["assets"][:-1], [*original["assets"][:-1], original["assets"][0]]):
            with self.assertRaises(ValueError):
                live.validate_assets({**original, "assets": assets}, TARGET)

    def test_url_and_redirect_boundaries(self):
        good = live.DOWNLOAD + "v" + TARGET + "/update.json"
        self.assertTrue(live.allowed(good))
        self.assertTrue(live.allowed(live.API + "/releases", api=True))
        self.assertTrue(live.allowed("https://release-assets.githubusercontent.com/file?signature=fixture"))
        for url in ("http://github.com/" + live.REPO + "/releases/download/v1/a",
                    "https://github.com:443/" + live.REPO + "/releases/download/v1/a",
                    "https://github.com/other/repo/releases/download/v1/a",
                    "https://github.com@evil.example/a", "https://release-assets.githubusercontent.com.evil.example/a",
                    good + "#fragment", "https://release-assets.githubusercontent.com:bad/a"):
            self.assertFalse(live.allowed(url), url)
        self.assertFalse(live.allowed("https://release-assets.githubusercontent.com/file", api=True))
        with self.assertRaises(ValueError):
            live.Redirects(True).redirect_request(None, None, 302, "", {}, good)


    def test_metadata_token_is_unredirected_and_never_sent_to_assets(self):
        api = live.API + "/releases"
        asset = live.DOWNLOAD + "v" + TARGET + "/update.json"
        cdn = "https://release-assets.githubusercontent.com/file"
        for url, is_api in ((api, True), (asset, False), (cdn, False)):
            with self.subTest(url=url), patch.dict(os.environ, {live.API_TOKEN_ENV: "fixture-token"}), \\
                    patch.object(live, "build_opener") as opener:
                response = opener.return_value.open.return_value.__enter__.return_value
                response.status = 200
                response.geturl.return_value = url
                response.read.return_value = b"{}"
                self.assertEqual(live.fetch(url, 2, api=is_api), b"{}")
                request = opener.return_value.open.call_args.args[0]
                self.assertNotIn("Authorization", request.headers)
                self.assertEqual(request.unredirected_hdrs.get("Authorization"),
                                 "Bearer fixture-token" if is_api else None)
                if is_api:
                    with self.assertRaises(ValueError):
                        live.Redirects(True).redirect_request(request, None, 302, "", {}, cdn)
        with patch.dict(os.environ, {live.API_TOKEN_ENV: "fixture-token"}), patch.object(live, "build_opener") as opener:
            with self.assertRaises(ValueError):
                live.fetch("https://api.github.com/repos/other/repo/releases", 2, api=True)
            opener.assert_not_called()

    def test_metadata_fetch_without_token_remains_supported(self):
        with patch.dict(os.environ, {}, clear=True), patch.object(live, "build_opener") as opener:
            response = opener.return_value.open.return_value.__enter__.return_value
            response.status = 200
            response.geturl.return_value = live.API + "/releases"
            response.read.return_value = b"{}"
            self.assertEqual(live.fetch(live.API + "/releases", 2, api=True), b"{}")
            self.assertIsNone(opener.return_value.open.call_args.args[0].get_header("Authorization"))

    def test_rate_limit_delay_honors_reset_and_retry_after(self):
        url = live.API + "/releases"
        with patch.object(live.time, "time", return_value=100):
            for code, headers, expected in (
                (403, {"X-RateLimit-Remaining": "0", "X-RateLimit-Reset": "105"}, 6),
                (403, {"Retry-After": "7"}, 7),
                (429, {}, 2),
                (429, {"Retry-After": "8", "X-RateLimit-Remaining": "0", "X-RateLimit-Reset": "105"}, 8),
                (403, {}, None),
                (401, {"Retry-After": "2"}, None),
                (403, {"X-RateLimit-Remaining": "0", "X-RateLimit-Reset": "200"}, None),
                (429, {"Retry-After": "31"}, None),
                (429, {"Retry-After": "invalid"}, None),
                (403, {"X-RateLimit-Remaining": "0"}, None),
            ):
                with self.subTest(code=code, headers=headers):
                    error = HTTPError(url, code, "fixture", headers, None)
                    self.assertEqual(live.rate_limit_delay(error, 0), expected)

    def test_metadata_retry_is_bounded_and_preserves_response_checks(self):
        url = live.API + "/releases"
        with patch.object(live, "build_opener") as opener, patch.object(live.time, "sleep") as sleep:
            response = MagicMock()
            body = response.__enter__.return_value
            body.status = 200
            body.geturl.return_value = url
            body.read.return_value = b"{}"
            error = HTTPError(url, 429, "fixture", {"Retry-After": "3"}, BytesIO())
            opener.return_value.open.side_effect = [error, response]
            self.assertEqual(live.fetch(url, 2, api=True), b"{}")
            self.assertEqual(opener.call_count, 2)
            sleep.assert_called_once_with(3)
        with patch.object(live, "build_opener") as opener, patch.object(live.time, "sleep") as sleep:
            opener.return_value.open.side_effect = [
                HTTPError(url, 429, "fixture", {}, BytesIO()) for _ in range(live.API_ATTEMPTS)]
            with self.assertRaises(HTTPError):
                live.fetch(url, 2, api=True)
            self.assertEqual(opener.call_count, live.API_ATTEMPTS)
            self.assertEqual([call.args[0] for call in sleep.call_args_list], [2, 4])

    def test_no_retry_for_permission_errors_or_public_asset_downloads(self):
        for url, api, code, headers in (
            (live.API + "/releases", True, 403, {}),
            (live.API + "/releases", True, 401, {"Retry-After": "1"}),
            (live.DOWNLOAD + "v" + TARGET + "/update.json", False, 429, {"Retry-After": "1"}),
            (live.API + "/releases", True, 429, {"Retry-After": "31"}),
        ):
            with self.subTest(url=url, code=code), patch.object(live, "build_opener") as opener, \\
                    patch.object(live.time, "sleep") as sleep:
                opener.return_value.open.side_effect = HTTPError(url, code, "fixture", headers, BytesIO())
                with self.assertRaises(HTTPError):
                    live.fetch(url, 2, api=api)
                opener.assert_called_once()
                sleep.assert_not_called()

    def test_retrieve_fails_before_bundle_verifier_on_corrupt_bytes(self):
        ref = {"ref": "refs/tags/v" + TARGET, "object": {"type": "commit", "sha": COMMIT}}
        with tempfile.TemporaryDirectory() as work, patch.object(live, "json_api", side_effect=[ref, release()]), \
                patch.object(live, "fetch", return_value=b"corrupt"), patch.object(live, "verify") as verify:
            with self.assertRaisesRegex(ValueError, "digest/size"):
                live.retrieve(TARGET, COMMIT, Path(work) / "target")
            verify.assert_not_called()

    def test_retrieve_verifies_bundle_and_rechecks_public_identity(self):
        ref = {"ref": "refs/tags/v" + TARGET, "object": {"type": "commit", "sha": COMMIT}}
        result = release()
        with tempfile.TemporaryDirectory() as work, patch.object(live, "json_api", side_effect=[ref, result, ref, result]), \
                patch.object(live, "fetch", side_effect=lambda url, size: url.rsplit("/", 1)[1].encode()), patch.object(live, "verify") as verify:
            dest = Path(work) / "target"
            live.retrieve(TARGET, COMMIT, dest)
            verify.assert_called_once_with(dest, TARGET, COMMIT)
            self.assertEqual((dest / "update.json").read_bytes(), b"update.json")

    def test_changed_release_detected_after_download(self):
        ref = {"ref": "refs/tags/v" + TARGET, "object": {"type": "commit", "sha": COMMIT}}
        result = release()
        changed = copy.deepcopy(result)
        changed["assets"][0]["digest"] = "sha256:" + "0" * 64
        with tempfile.TemporaryDirectory() as work, patch.object(live, "json_api", side_effect=[ref, result, ref, changed]), \
                patch.object(live, "fetch", side_effect=lambda url, size: url.rsplit("/", 1)[1].encode()), patch.object(live, "verify"):
            with self.assertRaisesRegex(ValueError, "changed"):
                live.retrieve(TARGET, COMMIT, Path(work) / "target")
