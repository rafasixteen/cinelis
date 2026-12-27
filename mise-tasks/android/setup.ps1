#!/usr/bin/env pwsh
#MISE description="Provision the Mise-managed CineLis Android environment"

$ErrorActionPreference = 'Stop'

$sdkRoot = $env:ANDROID_HOME
if ([string]::IsNullOrWhiteSpace($sdkRoot)) {
    $sdkRoot = $env:ANDROID_SDK_ROOT
}
if ([string]::IsNullOrWhiteSpace($sdkRoot)) {
    throw 'ANDROID_HOME or ANDROID_SDK_ROOT must be set by mise before running android:setup.'
}
$apiLevel = $env:ANDROID_API_LEVEL
$buildTools = $env:ANDROID_BUILD_TOOLS
if ([string]::IsNullOrWhiteSpace($apiLevel) -or [string]::IsNullOrWhiteSpace($buildTools)) {
    throw 'ANDROID_API_LEVEL and ANDROID_BUILD_TOOLS must be set by mise before running android:setup.'
}

& sdkmanager "--sdk_root=$sdkRoot" 'platform-tools' "platforms/android-$apiLevel.0" "build-tools/$buildTools"
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}

Write-Output 'Android SDK licenses are interactive; answer them in the prompt.'
& sdkmanager "--sdk_root=$sdkRoot" '--licenses'
exit $LASTEXITCODE
