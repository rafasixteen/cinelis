#!/usr/bin/env pwsh
#MISE description="Format Mise shell task scripts"
#USAGE flag "--check" help="Check formatting without modifying files"

$ErrorActionPreference = 'Stop'

Set-Location $env:MISE_CONFIG_ROOT
$shellFiles = @(Get-ChildItem mise-tasks -Recurse -Filter '*.sh' -File | Select-Object -ExpandProperty FullName)
$shellFiles += (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.sh')
if ($shellFiles.Count -eq 0) { throw 'No shell task files found.' }
if ($env:usage_check -eq 'true') { & shfmt -d -i 4 -ci -ln bash $shellFiles } else { & shfmt -w -i 4 -ci -ln bash $shellFiles }
exit $LASTEXITCODE
