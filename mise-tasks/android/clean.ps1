#!/usr/bin/env pwsh
#MISE description="Clean CineLis Android build outputs"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
Invoke-AndroidGradle clean
