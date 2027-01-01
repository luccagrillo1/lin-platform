#!/usr/bin/env bash
# Single events and organizer/venue pages carry lin's CSS instead of relying on Astra's. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-events.sh                 dry run
#   ./2026-12-22-events.sh apply
#   ./2026-12-22-events.sh rollback        dry run of the undo
#   ./2026-12-22-events.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-events.php "$@"
