#!/usr/bin/env bash
# Set the SEOPress search description on Sponsor a Page, List your business
# and Get verified (SEO audit 2026-12-23, F3). Only pages without one are
# written. What they had is saved in option
# lin_mig_2026_12_23_page_descriptions_before.
#
#   ./2026-12-23-page-descriptions.sh                 dry run
#   ./2026-12-23-page-descriptions.sh apply
#   ./2026-12-23-page-descriptions.sh rollback        dry run of the undo
#   ./2026-12-23-page-descriptions.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-23-page-descriptions.php "$@"
