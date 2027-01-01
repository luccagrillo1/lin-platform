#!/usr/bin/env bash
# Move the plain pages (Terms, Privacy, Security, Refund, Data deletion, Sitemap,
# Vendor Showcase) to the `lin` theme. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-plain-pages.sh                 dry run
#   ./2026-12-22-plain-pages.sh apply
#   ./2026-12-22-plain-pages.sh rollback        dry run of the undo
#   ./2026-12-22-plain-pages.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-plain-pages.php "$@"
