#!/usr/bin/env pwsh
#MISE description="Install CineLis tools and PHP dependencies"

$ErrorActionPreference = 'Stop'

Set-Location $env:MISE_CONFIG_ROOT
& mise install
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
& docker run --rm --volume "$($env:MISE_CONFIG_ROOT):/app" --workdir /app composer:2 install
exit $LASTEXITCODE
