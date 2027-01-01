#!/usr/bin/env bash
# Switch on the `lin` header, phone menu and footer (option lin_header_enabled).
# Run 2026-12-22-activate-lin.sh first, and deploy lin 0.2.3 or later.
#
#   ./2026-12-22-header-footer.sh                 dry run
#   ./2026-12-22-header-footer.sh apply
#   ./2026-12-22-header-footer.sh rollback        dry run of the undo
#   ./2026-12-22-header-footer.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-header-footer.php "$@"
