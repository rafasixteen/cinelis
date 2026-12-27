#!/usr/bin/env pwsh
#MISE description="Stream CineLis Android logs"
#USAGE flag "-d --device <serial>" help="Target Android device"
#USAGE flag "-p --priority <priority>" help="Fallback log priority when the app is not running"

$ErrorActionPreference = 'Stop'
. (Join-Path $env:MISE_CONFIG_ROOT 'scripts/android.ps1')
$serial = Select-AndroidDevice $env:usage_device
Stream-AndroidLogs $serial $(if ($env:usage_priority) { $env:usage_priority } else { 'V' })
