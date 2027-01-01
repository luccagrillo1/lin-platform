#!/usr/bin/env bash
# Move Submit an Event (/services/event-calendar/submit-an-event/) to
# templates/page-plain-notitle.php. Run 2026-12-22-activate-lin.sh first.
# The old template is saved in option lin_mig_2026_12_22_submit_event_before.
#
#   ./2026-12-22-submit-event.sh                 dry run
#   ./2026-12-22-submit-event.sh apply
#   ./2026-12-22-submit-event.sh rollback        dry run of the undo
#   ./2026-12-22-submit-event.sh rollback apply
#
# Order: local, staging, then production after a fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-22-submit-event.php "$@"
