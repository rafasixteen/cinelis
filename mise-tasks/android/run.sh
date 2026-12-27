#!/usr/bin/env bash
#MISE description="Build, install, and launch the CineLis Android application"
#MISE interactive=true
#USAGE flag "--release" help="Build and run the release variant"
#USAGE flag "--debug" help="Build and run the debug variant"
#USAGE flag "-d --device <serial>" help="Target Android device"
#USAGE flag "-a --avd <name>" help="Start and target an Android Virtual Device"
#USAGE arg "[gradle_args]..." var=#true double_dash="preserve" help="Arguments forwarded to Gradle"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
if [[ "${usage_release:-false}" == true && "${usage_debug:-false}" == true ]]; then
    echo 'Choose either --debug or --release, not both.' >&2
    exit 2
fi

android_parse_gradle_args "${usage_gradle_args:-}"
target="$(android_choose_target "${usage_device:-}" "${usage_avd:-}")"
target_kind="${target%%:*}"
target_value="${target#*:}"

if [[ "${usage_release:-false}" == true ]]; then
    android_gradle :app:assembleRelease "${gradle_args[@]}"
    apk='android/app/build/outputs/apk/release/app-release.apk'
else
    android_gradle :app:assembleDebug "${gradle_args[@]}"
    apk='android/app/build/outputs/apk/debug/app-debug.apk'
fi

if [[ "$target_kind" == avd ]]; then
    serial="$(android_start_avd "$target_value")"
else
    serial="$target_value"
fi
android_install_apk "$serial" "$apk"
android_launch_app "$serial"
printf 'Launched %s on %s.\n' "$CINELIS_APPLICATION_ID" "$serial"
