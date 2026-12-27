#!/usr/bin/env bash
#MISE description="List connected CineLis Android devices and AVDs"

set -euo pipefail

source "${MISE_CONFIG_ROOT:?Run this task through mise}/scripts/android.sh"
android_list_devices
