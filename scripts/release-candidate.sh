#!/usr/bin/env bash
# Read-only candidate preparation. Does not tag, publish, or write repository metadata.
set -euo pipefail
export LC_ALL=C TZ=UTC
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$root"
test -z "$(git status --porcelain --untracked-files=normal)"
commit="$(git rev-parse HEAD)"
version="$(sed -n 's/^ \* Version: //p' chapclick-framework.php)"
export SOURCE_DATE_EPOCH="$(git show -s --format=%ct HEAD)"
test "$version" = "$(node -p "require('./package.json').version")"
work="$(mktemp -d)"
trap 'git -C "$root" worktree remove --force "$work/checkout" 2>/dev/null || true; rm -rf "$work"' EXIT
first="$root/build/chapclick-framework-admin-ui.zip"
python3 scripts/package_archive.py verify "$first"
git worktree add --detach "$work/checkout" "$commit"
(
    cd "$work/checkout"
    npm ci --no-audit --no-fund
    npm run build
    composer package
)
second="$work/checkout/build/chapclick-framework-admin-ui.zip"
if ! cmp -s "$first" "$second"; then
    echo "Independent install ZIP build differs." >&2
    python3 - "$first" "$second" <<'PY'
import sys, zipfile, hashlib
def hashes(path):
    with zipfile.ZipFile(path) as z:
        return {name: hashlib.sha256(z.read(name)).hexdigest() for name in z.namelist()}
a, b = map(hashes, sys.argv[1:])
for name in sorted(a.keys() | b.keys()):
    if a.get(name) != b.get(name):
        print(name, a.get(name), b.get(name))
PY
    exit 1
fi
echo "Independent builds are byte-identical."
out="$root/build/candidate"
mkdir -p "$out"
name="chapclick-framework-$version"
cp "$first" "$out/$name.zip"
git archive --format=tar --prefix="$name-source/" "$commit" | gzip -n > "$out/$name-source.tar.gz"
unzip -p "$first" chapclick-framework/dist/DEPENDENCIES.json > "$out/DEPENDENCIES.json"
unzip -p "$first" chapclick-framework/dist/THIRD-PARTY-NOTICES.txt > "$out/THIRD-PARTY-NOTICES.txt"
unzip -p "$first" chapclick-framework/BUILD-INFO.json > "$out/BUILD-INFO.json"
cp "docs/release-notes-${version%%-*}.md" "$out/RELEASE-NOTES.md"
# Fail on high/critical frontend findings, or any locked Composer advisory.
npm audit --omit=dev --audit-level=high --json > "$out/npm-runtime-audit.json"
composer audit --locked --format=json --no-interaction > "$out/composer-audit.json"
# Dev-only findings are preserved for maintainer review; do not claim clean dev dependencies.
npm audit --json > "$out/npm-all-audit.json" || {
    node -e 'const r=require(process.argv[1]); if (!r.metadata || r.error) process.exit(1)' "$out/npm-all-audit.json"
}
{
    printf 'commit=%s\nversion=%s\nsource_date_epoch=%s\n' "$commit" "$version" "$SOURCE_DATE_EPOCH"
    printf 'reproducibility=byte-identical independent clean worktree (same runner and tools)\n'
    php -v
    composer --version
    node --version
    npm --version
    python3 --version
} > "$out/BUILD-TOOLS.txt"
(cd "$out" && sha256sum -- "$name.zip" "$name-source.tar.gz" BUILD-INFO.json BUILD-TOOLS.txt DEPENDENCIES.json THIRD-PARTY-NOTICES.txt RELEASE-NOTES.md npm-runtime-audit.json npm-all-audit.json composer-audit.json > SHA256SUMS && sha256sum --check SHA256SUMS)
echo "Prepared candidate $version; publication requires separate maintainer approval."
