#!/usr/bin/env bash
#MISE description="Build and install the CineLis debug APK"
#USAGE flag "-d --device <serial>" help="Target Android device"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
android_gradle :app:assembleDebug
serial="$(android_select_device "${usage_device:-}")"
android_install_apk "$serial" "android/app/build/outputs/apk/debug/app-debug.apk"
printf 'Installed %s on %s.\n' "$CINELIS_APPLICATION_ID" "$serial"
