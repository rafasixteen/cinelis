#!/usr/bin/env pwsh
#MISE description="Check CineLis Android development tooling"

$ErrorActionPreference = 'Stop'

Set-Location $env:MISE_CONFIG_ROOT
$failures = 0
function Test-Required([string]$Label, [scriptblock]$Check) {
    try { & $Check | Out-Null; Write-Output ("  OK       {0}" -f $Label) }
    catch { Write-Output ("  MISSING  {0}" -f $Label); $script:failures++ }
}

Write-Output 'CineLis Android development environment'
Write-Output ("  Mise      {0}" -f ((mise --version | Select-Object -First 1)))
Write-Output ("  Java      {0}" -f ((java -version 2>&1 | Select-Object -First 1)))
Write-Output ("  SDK       {0}" -f $(if ($env:ANDROID_HOME) { $env:ANDROID_HOME } else { 'unset' }))
$apiLevel = if ($env:ANDROID_API_LEVEL) { $env:ANDROID_API_LEVEL } else { 'unset' }
$buildTools = if ($env:ANDROID_BUILD_TOOLS) { $env:ANDROID_BUILD_TOOLS } else { 'unset' }

Test-Required 'JDK 17' { if (-not ((java -version 2>&1) -match 'version "17')) { throw 'JDK 17 required' } }
Test-Required 'Gradle Wrapper' { if (-not (Test-Path 'android/gradlew.bat')) { throw 'Gradle wrapper missing' } }
Test-Required 'Android SDK directory' { if (-not (Test-Path $env:ANDROID_HOME)) { throw 'Android SDK missing' } }
Test-Required 'sdkmanager' { if (-not (Get-Command sdkmanager -ErrorAction SilentlyContinue)) { throw 'sdkmanager missing' } }
Test-Required 'adb' { if (-not (Get-Command adb -ErrorAction SilentlyContinue)) { throw 'adb missing' } }
Test-Required "Android platform android-$apiLevel.0" { if (-not (Test-Path (Join-Path $env:ANDROID_HOME "platforms/android-$apiLevel.0"))) { throw 'Android platform missing' } }
Test-Required "Android build tools $buildTools" { if (-not (Test-Path (Join-Path $env:ANDROID_HOME "build-tools/$buildTools"))) { throw 'Android build tools missing' } }

Push-Location android
try { & .\gradlew.bat --version | Select-String '^Gradle ' | Select-Object -First 1 | ForEach-Object { Write-Output ("  OK       {0}" -f $_.ToString()) } } catch { Write-Output '  MISSING  Gradle Wrapper execution'; $failures++ } finally { Pop-Location }
if (Get-Command emulator -ErrorAction SilentlyContinue) { Write-Output '  OK       Android emulator (optional)' } else { Write-Output '  OPTIONAL Android emulator is not installed' }
if ($failures -gt 0) { throw "Doctor found $failures required issue(s). Run: mise run android:setup" }
Write-Output 'Doctor checks passed.'
