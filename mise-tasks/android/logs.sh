#!/usr/bin/env bash
#MISE description="Stream CineLis Android logs"
#USAGE flag "-d --device <serial>" help="Target Android device"
#USAGE flag "-p --priority <priority>" help="Fallback log priority when the app is not running"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
serial="$(android_select_device "${usage_device:-}")"
android_stream_logs "$serial" "${usage_priority:-V}"
