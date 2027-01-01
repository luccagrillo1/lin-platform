#!/usr/bin/env bash
# Move the shared "contact" band (block 3266, Home and Services) to core blocks, and
# rename it in Home's custom CSS and motion script. Run 2026-12-22-activate-lin.sh and
# 2026-12-22-home.sh first, and deploy lin with inc/shared-blocks.php.
#
#   ./2026-12-22-block-3266.sh                 dry run
#   ./2026-12-22-block-3266.sh apply
#   ./2026-12-22-block-3266.sh rollback        dry run of the undo
#   ./2026-12-22-block-3266.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-block-3266.php "$@"
