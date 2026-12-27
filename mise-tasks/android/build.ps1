#!/usr/bin/env pwsh
#MISE description="Build the CineLis Android application"
#USAGE flag "-r --release" help="Build the release variant"
#USAGE arg "[gradle_args]..." var=#true double_dash="preserve" help="Arguments forwarded to Gradle"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')

$variant = if ($env:usage_release -eq 'true') { 'release' } else { 'debug' }
$task = if ($variant -eq 'release') { ':app:assembleRelease' } else { ':app:assembleDebug' }
Invoke-AndroidGradle $task @args
$apkDirectory = Join-Path $env:MISE_CONFIG_ROOT "android/app/build/outputs/apk/$variant"
Write-Output 'APK output:'
Get-ChildItem -Path $apkDirectory -Filter '*.apk' -File | Select-Object -ExpandProperty FullName
