#!/usr/bin/env pwsh
#MISE description="Build, install, and launch the CineLis Android application"
#MISE interactive=true
#USAGE flag "--release" help="Build and run the release variant"
#USAGE flag "--debug" help="Build and run the debug variant"
#USAGE flag "-d --device <serial>" help="Target Android device"
#USAGE flag "-a --avd <name>" help="Start and target an Android Virtual Device"
#USAGE arg "[gradle_args]..." var=#true double_dash="preserve" help="Arguments forwarded to Gradle"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
if ($env:usage_release -eq 'true' -and $env:usage_debug -eq 'true') { throw 'Choose either --debug or --release, not both.' }

$target = Choose-AndroidTarget $env:usage_device $env:usage_avd
$kind, $value = $target -split ':', 2
if ($env:usage_release -eq 'true') {
    Invoke-AndroidGradle :app:assembleRelease @args
    $apk = Join-Path $env:MISE_CONFIG_ROOT 'android/app/build/outputs/apk/release/app-release.apk'
} else {
    Invoke-AndroidGradle :app:assembleDebug @args
    $apk = Join-Path $env:MISE_CONFIG_ROOT 'android/app/build/outputs/apk/debug/app-debug.apk'
}
$serial = if ($kind -eq 'avd') { Start-AndroidAvd $value } else { $value }
Install-AndroidApk $serial $apk
Launch-AndroidApp $serial
Write-Output "Launched $script:CinelisApplicationId on $serial."
