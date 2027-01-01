#!/usr/bin/env bash
# Flow audit L1 and L3: Hidden Gems' intro loses its Pine 100 colour (1.1:1) and
# LIS Up's page title is turned off so it has one H1. Needs 2026-12-22-all-posts
# first. The old state is saved in option lin_mig_2026_12_23_post_lists_before.
#
#   ./2026-12-23-post-lists.sh                 dry run
#   ./2026-12-23-post-lists.sh apply
#   ./2026-12-23-post-lists.sh rollback        dry run of the undo
#   ./2026-12-23-post-lists.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-23-post-lists.php "$@"
