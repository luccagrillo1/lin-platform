#!/usr/bin/env bash
# Move ten more simple pages (account overview, events and saved; directory A-Z
# and All Listings; For Rent, For Sale, List a Property; Post a Job Opening, My
# Job Postings) to templates/page-plain.php. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-more-plain-pages.sh                 dry run
#   ./2026-12-22-more-plain-pages.sh apply
#   ./2026-12-22-more-plain-pages.sh rollback        dry run of the undo
#   ./2026-12-22-more-plain-pages.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-more-plain-pages.php "$@"
