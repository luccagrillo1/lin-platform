#!/usr/bin/env bash
# Move the shared "questions" band (block 3026, About and Creative Studio) to core blocks.
# Run 2026-12-22-activate-lin.sh first, and deploy lin with inc/shared-blocks.php.
#
#   ./2026-12-22-block-3026.sh                 dry run
#   ./2026-12-22-block-3026.sh apply
#   ./2026-12-22-block-3026.sh rollback        dry run of the undo
#   ./2026-12-22-block-3026.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-block-3026.php "$@"
