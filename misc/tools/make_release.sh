#!/bin/sh
# Build the archive that the updater downloads, from a committed version.
# Usage: misc/tools/make_release.sh 2.0.0 [output directory]
# Then publish the release with the archive, and commit latest_version.json last:
# the installations are told about the update as soon as it is on the main branch.
set -e
VER="$1"
OUT="${2:-.}"
REPO='https://github.com/flanesi/123solar'
[ -n "$VER" ] || { echo "Usage: $0 version [output directory]"; exit 1; }
ROOT=$(git rev-parse --show-toplevel)
git -C "$ROOT" show HEAD:scripts/version.php | grep -q "'123Solar $VER'" || { echo "scripts/version.php is not at $VER"; exit 1; }
FILE="$OUT/123solar$VER.tar.gz"
git -C "$ROOT" archive --format=tar --prefix=123solar/ HEAD | gzip -n > "$FILE"
MD5=$(md5sum "$FILE" | cut -d' ' -f1)
cat > "$OUT/latest_version.json" <<EOF
{
    "LASTVERSION": "123Solar $VER",
    "LINK": "$REPO/releases/download/$VER/123solar$VER.tar.gz",
    "md5": "$MD5"
}
EOF
echo "$FILE"
