#!/usr/bin/env bash
# Grandfathered Standard customers get Featured (decision 2026-12-20).
# Needs LIS Directory 0.87.0+ deployed first (files before database, plan §2).
#
#   ./2026-12-20-standard-to-featured.sh              dry run: lists what would change
#   ./2026-12-20-standard-to-featured.sh apply        grants Featured
#   ./2026-12-20-standard-to-featured.sh rollback     dry run of the undo
#   ./2026-12-20-standard-to-featured.sh rollback apply
#
# Run it where WP-CLI runs for the site (e.g. over SSH), from this folder.
# Order: local, staging, then production after a fresh Jetpack backup.
# A rollback also needs the code turned off (filter lis_directory_standard_includes_featured
# → false), or a later Standard renewal grants Featured again.
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-20-standard-to-featured.php "$@"
