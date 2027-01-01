#!/usr/bin/env bash
# Move the directory sales pages (Get verified, List your business, How it
# works, Add Listing, Edit Listing) and Sponsor a Page to the lin plain
# templates (page-plain.php; Add Listing page-plain-noheader.php). Run
# 2026-12-22-activate-lin.sh first. The old templates are saved in option
# lin_mig_2026_12_23_sales_pages_before.
#
#   ./2026-12-23-sales-pages.sh                 dry run
#   ./2026-12-23-sales-pages.sh apply
#   ./2026-12-23-sales-pages.sh rollback        dry run of the undo
#   ./2026-12-23-sales-pages.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-23-sales-pages.php "$@"
