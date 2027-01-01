#!/usr/bin/env bash
# Single real-estate listings take Astra's few CSS rules from lin. Run 2026-12-22-activate-lin.sh first.
#
#   ./2026-12-22-real-estate-listings.sh                 dry run
#   ./2026-12-22-real-estate-listings.sh apply
#   ./2026-12-22-real-estate-listings.sh rollback        dry run of the undo
#   ./2026-12-22-real-estate-listings.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-real-estate-listings.php "$@"
