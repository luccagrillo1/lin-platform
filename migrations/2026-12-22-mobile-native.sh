#!/usr/bin/env bash
# Switch on the phone polish stylesheet (option lin_mobile_native).
# Run 2026-12-22-activate-lin.sh first, and deploy a lin that requires inc/mobile-native.php.
#
#   ./2026-12-22-mobile-native.sh                 dry run
#   ./2026-12-22-mobile-native.sh apply
#   ./2026-12-22-mobile-native.sh rollback        dry run of the undo
#   ./2026-12-22-mobile-native.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-mobile-native.php "$@"
