#!/usr/bin/env bash
#MISE description="Provision the Mise-managed CineLis Android environment"

set -euo pipefail

sdk_root="${ANDROID_HOME:-${ANDROID_SDK_ROOT:-}}"
if [[ -z "$sdk_root" ]]; then
    echo 'ANDROID_HOME or ANDROID_SDK_ROOT must be set by mise before running android:setup.' >&2
    exit 1
fi
api_level="${ANDROID_API_LEVEL:?ANDROID_API_LEVEL must be set by mise}"
build_tools="${ANDROID_BUILD_TOOLS:?ANDROID_BUILD_TOOLS must be set by mise}"

sdkmanager "--sdk_root=$sdk_root" \
    'platform-tools' \
    "platforms/android-${api_level}.0" \
    "build-tools/${build_tools}"

echo 'Android SDK licenses are interactive; answer them in the prompt.'
sdkmanager "--sdk_root=$sdk_root" '--licenses'
