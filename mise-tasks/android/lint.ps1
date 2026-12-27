#!/usr/bin/env pwsh
#MISE description="Run ShellCheck and Android Lint"

$ErrorActionPreference = 'Stop'

Set-Location $env:MISE_CONFIG_ROOT
$shellFiles = @(Get-ChildItem mise-tasks -Recurse -Filter '*.sh' -File | Select-Object -ExpandProperty FullName)
$shellFiles += (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.sh')
& shellcheck --severity=warning $shellFiles
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
Invoke-AndroidGradle :app:lintDebug
