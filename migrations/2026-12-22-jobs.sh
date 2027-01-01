#!/usr/bin/env bash
# Let the lin theme carry the jobs pages' Astra base CSS. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-jobs.sh                 dry run
#   ./2026-12-22-jobs.sh apply
#   ./2026-12-22-jobs.sh rollback        dry run of the undo
#   ./2026-12-22-jobs.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-jobs.php "$@"
