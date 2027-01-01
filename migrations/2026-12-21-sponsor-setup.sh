#!/usr/bin/env bash
# Page sponsors (Events calendar, Jobs board): create what Sponsor Settings →
# Quick setup makes by hand, so production gets it from a committed script
# (rule 3). Needs LIS Directory 0.87.0 or later active on the site.
#
#   ./2026-12-21-sponsor-setup.sh                  dry run: lists what would change
#   ./2026-12-21-sponsor-setup.sh apply            creates and publishes the "Page Sponsor"
#                                                  product, creates the /sponsor/ page
#   ./2026-12-21-sponsor-setup.sh slots on [apply]   shows the sponsor cards to visitors
#   ./2026-12-21-sponsor-setup.sh slots off [apply]  hides them again (admins still see them)
#   ./2026-12-21-sponsor-setup.sh rollback [apply]   trashes only what this script created
#
# Release order on production (each with Lucca's go-ahead, after a fresh Jetpack backup):
#   1. this script, apply
#   2. ./2026-12-21-sponsor-prices.sh apply      ($250 / month, yearly off sale)
#   3. this script, slots on apply               (only when the cards should go public)
# Run it where WP-CLI runs for the site (e.g. over SSH), from this folder.
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-21-sponsor-setup.php "$@"
