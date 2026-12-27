#!/usr/bin/env bash
#MISE description="Run ShellCheck and Android Lint"

set -euo pipefail

cd "${MISE_CONFIG_ROOT:?Run this task through mise}"
shell_files=()
while IFS= read -r -d '' file; do shell_files+=("$file"); done < <(find mise-tasks -type f -name '*.sh' -print0)
shell_files+=(scripts/android.sh)
shellcheck --severity=warning "${shell_files[@]}"
source scripts/android.sh
android_gradle :app:lintDebug
