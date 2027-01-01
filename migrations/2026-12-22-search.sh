#!/usr/bin/env bash
# Style the site search results page with the `lin` theme. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-search.sh                 dry run
#   ./2026-12-22-search.sh apply
#   ./2026-12-22-search.sh rollback        dry run of the undo
#   ./2026-12-22-search.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-search.php "$@"
