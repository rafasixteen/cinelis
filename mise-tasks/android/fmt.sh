#!/usr/bin/env bash
#MISE description="Format Mise shell task scripts"
#USAGE flag "--check" help="Check formatting without modifying files"

set -euo pipefail

cd "${MISE_CONFIG_ROOT:?Run this task through mise}"
shell_files=()
while IFS= read -r -d '' file; do shell_files+=("$file"); done < <(find mise-tasks -type f -name '*.sh' -print0)
shell_files+=(scripts/android.sh)
if ((${#shell_files[@]} == 0)); then
    echo 'No shell task files found.' >&2
    exit 1
fi
if [[ "${usage_check:-false}" == true ]]; then
    shfmt -d -i 4 -ci -ln bash "${shell_files[@]}"
else
    shfmt -w -i 4 -ci -ln bash "${shell_files[@]}"
fi
