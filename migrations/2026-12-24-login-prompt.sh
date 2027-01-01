#!/usr/bin/env bash
# Hand the sign-in card over from Code Snippets #18 and #45 to lis-directory
# (0.88.11, includes/login-prompt.php). Needs lis-directory 0.88.11 deployed first.
# The snippets are turned off, not deleted; their old state is saved in
# option lin_mig_2026_12_24_login_prompt_before.
#
#   ./2026-12-24-login-prompt.sh                 dry run
#   ./2026-12-24-login-prompt.sh apply
#   ./2026-12-24-login-prompt.sh rollback        dry run of the undo
#   ./2026-12-24-login-prompt.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-24-login-prompt.php "$@"
