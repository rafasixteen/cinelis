#!/usr/bin/env bash
#MISE description="List available CineLis tasks"

set -euo pipefail

exec mise tasks ls --extended
