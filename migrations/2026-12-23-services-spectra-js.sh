#!/usr/bin/env bash
# Flow audit L5: /services/ (2963) prints a stale Spectra script
# (uag-js-2963.js, "UAGBButtonChild is not defined"). Deletes the page's
# _uag_js_file_name and _uag_page_assets so Spectra rebuilds them. Production
# only has the problem (staging prints no Spectra files). The old meta is saved
# in option lin_mig_2026_12_23_services_spectra_js_before.
#
#   ./2026-12-23-services-spectra-js.sh                 dry run
#   ./2026-12-23-services-spectra-js.sh apply
#   ./2026-12-23-services-spectra-js.sh rollback        dry run of the undo
#   ./2026-12-23-services-spectra-js.sh rollback apply
#
# Order: local, staging (dry run: nothing to do there), then production after a
# fresh Jetpack backup (plan §2).
set -euo pipefail
cd "$(dirname "$0")"
wp eval-file 2026-12-23-services-spectra-js.php "$@"
