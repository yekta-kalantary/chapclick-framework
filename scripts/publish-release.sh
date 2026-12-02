#!/usr/bin/env bash
# Run only in the explicitly approved publishing job. Never overwrite tags or release assets.
set -euo pipefail
repo="$1"
version="$2"
commit="$3"
bundle="$4"
tag="v$version"
[[ "$version" =~ ^0\.2\.0-alpha\.[1-9][0-9]*$ ]]
[[ "$commit" =~ ^[a-f0-9]{40}$ ]]
[[ "$repo" == "$GITHUB_REPOSITORY" && "$GITHUB_REF" == "refs/heads/main" && "$GITHUB_SHA" == "$commit" ]]
python3 scripts/release_bundle.py verify "$bundle" "$version" "$commit"
# Refuse an existing tag or release, including a draft. Errors in reads also abort.
refs="$(gh api "repos/$repo/git/matching-refs/tags/$tag")"
jq -e --arg ref "refs/tags/$tag" 'type == "array" and all(.[]; .ref != $ref)' <<<"$refs" >/dev/null
releases="$(gh api --paginate --slurp "repos/$repo/releases?per_page=100")"
jq -e --arg tag "$tag" 'type == "array" and all(.[][]; .tag_name != $tag)' <<<"$releases" >/dev/null
test "$(gh api "repos/$repo/branches/main" --jq .commit.sha)" = "$commit"
# Lightweight version tag references the exact verified commit, not a moving branch.
gh api "repos/$repo/git/refs" -f ref="refs/tags/$tag" -f sha="$commit" >/dev/null
test "$(gh api "repos/$repo/git/ref/tags/$tag" --jq .object.sha)" = "$commit"
# A failed upload leaves a draft/tag for manual recovery, never a partial public release.
gh release create "$tag" "$bundle"/* --repo "$repo" --verify-tag --draft --prerelease \
    --latest=false --title "ChapClick $tag" --notes-file "$bundle/RELEASE-NOTES.md"
remote="$(mktemp -d)"
trap 'rm -rf "$remote"' EXIT
gh release download "$tag" --repo "$repo" --pattern '*' --dir "$remote"
python3 scripts/release_bundle.py verify "$remote" "$version" "$commit"
diff -qr "$bundle" "$remote"
test "$(gh release view "$tag" --repo "$repo" --json isDraft,isPrerelease --jq '.isDraft and .isPrerelease')" = true
test "$(gh api "repos/$repo/git/ref/tags/$tag" --jq .object.sha)" = "$commit"
test "$(gh api "repos/$repo/branches/main" --jq .commit.sha)" = "$commit"
gh release edit "$tag" --repo "$repo" --draft=false --latest=false
test "$(gh release view "$tag" --repo "$repo" --json isDraft,isPrerelease --jq '(.isDraft | not) and .isPrerelease')" = true
gh release view "$tag" --repo "$repo" --json url --jq .url
