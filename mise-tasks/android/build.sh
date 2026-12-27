#!/usr/bin/env bash
#MISE description="Build the CineLis Android application"
#USAGE flag "-r --release" help="Build the release variant"
#USAGE arg "[gradle_args]..." var=#true double_dash="preserve" help="Arguments forwarded to Gradle"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
android_parse_gradle_args "${usage_gradle_args:-}"

if [[ "${usage_release:-false}" == true ]]; then
    android_gradle :app:assembleRelease "${gradle_args[@]}"
    printf 'APK output:\n'
    find android/app/build/outputs/apk/release -maxdepth 1 -type f -name '*.apk' -print
else
    android_gradle :app:assembleDebug "${gradle_args[@]}"
    printf 'APK output:\n'
    find android/app/build/outputs/apk/debug -maxdepth 1 -type f -name '*.apk' -print
fi
