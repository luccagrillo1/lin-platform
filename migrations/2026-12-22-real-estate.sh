#!/usr/bin/env bash
# Move the Real Estate page to the `lin` theme. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-real-estate.sh                 dry run
#   ./2026-12-22-real-estate.sh apply
#   ./2026-12-22-real-estate.sh rollback        dry run of the undo
#   ./2026-12-22-real-estate.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-real-estate.php "$@"
