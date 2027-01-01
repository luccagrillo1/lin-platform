#!/usr/bin/env bash
# Remove Merchandise, the old Post a Job page and "Single Event", each with a
# 301 (decision 2026-12-23, rule 7). Needs lis-directory 0.88.4 deployed first
# (its includes/redirects.php serves the 301s). The old state is saved in
# option lin_mig_2026_12_23_remove_pages_before.
#
#   ./2026-12-23-remove-pages.sh                 dry run
#   ./2026-12-23-remove-pages.sh apply
#   ./2026-12-23-remove-pages.sh rollback        dry run of the undo
#   ./2026-12-23-remove-pages.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-23-remove-pages.php "$@"
