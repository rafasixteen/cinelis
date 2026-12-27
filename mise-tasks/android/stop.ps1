#!/usr/bin/env pwsh
#MISE description="Stop CineLis on an Android device without clearing data"
#USAGE flag "-d --device <serial>" help="Target Android device"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
$serial = Select-AndroidDevice $env:usage_device
Stop-AndroidApp $serial
Write-Output "Stopped $script:CinelisApplicationId on $serial."
