#!/usr/bin/env bash
# Switch from Astra to its child theme `lin`, keeping theme mods and Additional CSS.
#
#   ./2026-12-22-activate-lin.sh                 dry run
#   ./2026-12-22-activate-lin.sh apply
#   ./2026-12-22-activate-lin.sh rollback        dry run of the undo
#   ./2026-12-22-activate-lin.sh rollback apply
#
# Run it where WP-CLI runs for the site, from this folder, after `lin` is deployed.
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-activate-lin.php "$@"
