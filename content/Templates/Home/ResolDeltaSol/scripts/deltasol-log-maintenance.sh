#!/usr/bin/env bash
set -euo pipefail

LOG_DIR="/opt/deltasol/logs"

if [[ ! -d "$LOG_DIR" ]]; then
  exit 0
fi

# Legacy raw JSONL logs from the old --raw-jsonl mode. The active logger no longer writes these.
find "$LOG_DIR" -maxdepth 1 -type f \
  -name "vbus-*.jsonl" \
  ! -name "vbus-values-*" \
  ! -name "vbus-diagnostics-*" \
  -delete

# Keep decoded value history for 30 days, compressed after files are safely closed.
find "$LOG_DIR" -maxdepth 1 -type f -name "vbus-values-*.jsonl" -mtime +0 -exec gzip -n -- {} +
find "$LOG_DIR" -maxdepth 1 -type f \( -name "vbus-values-*.jsonl" -o -name "vbus-values-*.jsonl.gz" \) -mtime +30 -delete

# Raw binary and diagnostics are short-lived troubleshooting data.
find "$LOG_DIR" -maxdepth 1 -type f -name "vbus-*.raw" -mtime +0 -exec gzip -n -- {} +
find "$LOG_DIR" -maxdepth 1 -type f -name "vbus-diagnostics-*.jsonl" -mtime +0 -exec gzip -n -- {} +
find "$LOG_DIR" -maxdepth 1 -type f \( -name "vbus-*.raw" -o -name "vbus-*.raw.gz" -o -name "vbus-diagnostics-*.jsonl" -o -name "vbus-diagnostics-*.jsonl.gz" \) -mtime +6 -delete
