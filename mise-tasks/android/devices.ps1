#!/usr/bin/env pwsh
#MISE description="List connected CineLis Android devices and AVDs"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
Show-AndroidDevices
