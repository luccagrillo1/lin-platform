#!/usr/bin/env bash
# Move the three post-list pages (Hidden Gems, Sandpoint Brief, LIS Up)
# to the `lin` theme. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-all-posts.sh                 dry run
#   ./2026-12-22-all-posts.sh apply
#   ./2026-12-22-all-posts.sh rollback        dry run of the undo
#   ./2026-12-22-all-posts.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-all-posts.php "$@"
