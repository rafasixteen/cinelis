#!/usr/bin/env bash
#MISE description="Stop CineLis on an Android device without clearing data"
#USAGE flag "-d --device <serial>" help="Target Android device"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
serial="$(android_select_device "${usage_device:-}")"
android_stop_app "$serial"
printf 'Stopped %s on %s.\n' "$CINELIS_APPLICATION_ID" "$serial"
