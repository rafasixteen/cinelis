#!/usr/bin/env bash
#MISE description="Check CineLis Android development tooling"

set -euo pipefail

cd "${MISE_CONFIG_ROOT:?Run this task through mise}"
required_failures=0

required() {
    local label="$1"
    shift
    if "$@" >/dev/null 2>&1; then
        printf '  OK       %s\n' "$label"
    else
        printf '  MISSING  %s\n' "$label"
        required_failures=$((required_failures + 1))
    fi
}

printf 'CineLis Android development environment\n'
printf '  Mise      %s\n' "$(mise --version | head -n 1)"
printf '  Java      %s\n' "$(java -version 2>&1 | head -n 1)"
printf '  SDK       %s\n' "${ANDROID_HOME:-unset}"
api_level="${ANDROID_API_LEVEL:-unset}"
build_tools="${ANDROID_BUILD_TOOLS:-unset}"

required 'JDK 17' bash -c 'java -version 2>&1 | grep -q '\''version "17'\'''
required 'Gradle Wrapper' test -x android/gradlew
required 'Android SDK directory' test -d "${ANDROID_HOME:-}"
required 'sdkmanager' command -v sdkmanager
required 'adb' command -v adb
required "Android platform android-${api_level}.0" test -d "${ANDROID_HOME:-}/platforms/android-${api_level}.0"
required "Android build tools ${build_tools}" test -d "${ANDROID_HOME:-}/build-tools/${build_tools}"

if android_gradle_version="$(cd android && ./gradlew --version 2>/dev/null | awk '/^Gradle / { print $2; exit }')"; then
    printf '  OK       Gradle version %s\n' "${android_gradle_version:-unknown}"
else
    printf '  MISSING  Gradle Wrapper execution\n'
    required_failures=$((required_failures + 1))
fi

if command -v emulator >/dev/null 2>&1; then
    printf '  OK       Android emulator (optional)\n'
else
    printf '  OPTIONAL Android emulator is not installed\n'
fi

if ((required_failures > 0)); then
    printf '\nDoctor found %d required issue(s). Run: mise run android:setup\n' "$required_failures" >&2
    exit 1
fi

printf '\nDoctor checks passed.\n'
