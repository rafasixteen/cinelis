#!/usr/bin/env bash
#MISE description="Uninstall CineLis from an Android device"
#USAGE flag "-d --device <serial>" help="Target Android device"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
serial="$(android_select_device "${usage_device:-}")"
printf 'Uninstalling %s from %s will remove its application data.\n' "$CINELIS_APPLICATION_ID" "$serial"
android_uninstall_app "$serial"
