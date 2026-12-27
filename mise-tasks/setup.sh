#!/usr/bin/env bash
#MISE description="Install CineLis tools and PHP dependencies"

set -euo pipefail

cd "${MISE_CONFIG_ROOT:?Run this task through mise}"

mise install
docker run --rm \
    --user "$(id -u):$(id -g)" \
    --volume "${MISE_CONFIG_ROOT}:/app" \
    --workdir /app \
    composer:2 install
