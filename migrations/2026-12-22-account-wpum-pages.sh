#!/usr/bin/env bash
# Move the WP User Manager account pages (Profile, Password reset) to
# templates/page-plain.php. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-account-wpum-pages.sh                 dry run
#   ./2026-12-22-account-wpum-pages.sh apply
#   ./2026-12-22-account-wpum-pages.sh rollback        dry run of the undo
#   ./2026-12-22-account-wpum-pages.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-account-wpum-pages.php "$@"
