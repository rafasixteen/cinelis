#!/usr/bin/env bash
#MISE description="Clean CineLis Android build outputs"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
android_gradle clean
