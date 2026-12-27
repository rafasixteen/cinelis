#!/usr/bin/env pwsh
#MISE description="List available CineLis tasks"

$ErrorActionPreference = 'Stop'

& mise tasks ls --extended
exit $LASTEXITCODE
