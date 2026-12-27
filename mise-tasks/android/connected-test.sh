#!/usr/bin/env bash
#MISE description="Run CineLis Android connected tests"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
android_gradle :app:connectedDebugAndroidTest
