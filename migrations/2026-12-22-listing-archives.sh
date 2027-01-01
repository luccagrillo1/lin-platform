#!/usr/bin/env bash
# Style the business listing archives (/listings/ and /listing-category/<slug>/) with the `lin` theme instead of Astra's CSS. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-listing-archives.sh                 dry run
#   ./2026-12-22-listing-archives.sh apply
#   ./2026-12-22-listing-archives.sh rollback        dry run of the undo
#   ./2026-12-22-listing-archives.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-listing-archives.php "$@"
