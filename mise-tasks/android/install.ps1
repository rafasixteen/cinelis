#!/usr/bin/env pwsh
#MISE description="Build and install the CineLis debug APK"
#USAGE flag "-d --device <serial>" help="Target Android device"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
Invoke-AndroidGradle :app:assembleDebug
$serial = Select-AndroidDevice $env:usage_device
Install-AndroidApk $serial (Join-Path $env:MISE_CONFIG_ROOT 'android/app/build/outputs/apk/debug/app-debug.apk')
Write-Output "Installed $script:CinelisApplicationId on $serial."
