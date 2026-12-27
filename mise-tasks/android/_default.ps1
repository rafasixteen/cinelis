#!/usr/bin/env pwsh
#MISE description="List Android workflow tasks"

$ErrorActionPreference = 'Stop'

& mise tasks ls --extended | Select-String '^android(:|\s)'
exit $LASTEXITCODE
