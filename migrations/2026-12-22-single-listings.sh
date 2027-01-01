#!/usr/bin/env bash
# Draw single business listings' reviews and styles with the `lin` theme. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-single-listings.sh                 dry run
#   ./2026-12-22-single-listings.sh apply
#   ./2026-12-22-single-listings.sh rollback        dry run of the undo
#   ./2026-12-22-single-listings.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-single-listings.php "$@"
