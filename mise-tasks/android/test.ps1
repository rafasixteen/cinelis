#!/usr/bin/env pwsh
#MISE description="Run CineLis Android unit tests"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
Invoke-AndroidGradle :app:testDebugUnitTest
