#!/usr/bin/env bash
# Move the shared account tabs (block 4439) to core blocks. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-account-tabs.sh                 dry run
#   ./2026-12-22-account-tabs.sh apply
#   ./2026-12-22-account-tabs.sh rollback        dry run of the undo
#   ./2026-12-22-account-tabs.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-account-tabs.php "$@"
