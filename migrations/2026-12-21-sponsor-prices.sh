#!/usr/bin/env bash
# Page sponsor price: $250 / month per page, monthly only (decision 2026-12-21).
#
#   ./2026-12-21-sponsor-prices.sh              dry run: lists what would change
#   ./2026-12-21-sponsor-prices.sh apply        sets the prices
#   ./2026-12-21-sponsor-prices.sh rollback     dry run of the undo
#   ./2026-12-21-sponsor-prices.sh rollback apply
#
# Run it where WP-CLI runs for the site (e.g. over SSH), from this folder.
# Order: staging, then production after a fresh Jetpack backup.
# Existing subscriptions keep the price they were bought at; only new purchases change.
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-21-sponsor-prices.php "$@"
