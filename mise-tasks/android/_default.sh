#!/usr/bin/env bash
#MISE description="List Android workflow tasks"

set -euo pipefail

exec mise tasks ls --extended | awk '$1 == "android" || $1 ~ /^android:/'
