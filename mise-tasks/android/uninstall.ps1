#!/usr/bin/env pwsh
#MISE description="Uninstall CineLis from an Android device"
#USAGE flag "-d --device <serial>" help="Target Android device"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
$serial = Select-AndroidDevice $env:usage_device
Write-Output "Uninstalling $script:CinelisApplicationId from $serial will remove its application data."
Uninstall-AndroidApp $serial
