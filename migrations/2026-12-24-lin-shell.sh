#!/usr/bin/env bash
# Switch lin pages to lin's own page shell (header-lin.php / footer-lin.php;
# Astra-drop step 6). Needs lin 0.3.14 deployed first. No visible change.
# Sets option lin_shell_enabled; its old value is saved in
# option lin_mig_2026_12_24_lin_shell_before.
#
#   ./2026-12-24-lin-shell.sh                 dry run
#   ./2026-12-24-lin-shell.sh apply
#   ./2026-12-24-lin-shell.sh rollback        dry run of the undo
#   ./2026-12-24-lin-shell.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-24-lin-shell.php "$@"
