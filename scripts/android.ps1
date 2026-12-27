#!/usr/bin/env pwsh

$script:CinelisApplicationId = 'com.cinelis.app'
$script:CinelisActivity = 'cinelis/.MainActivity'
$script:CinelisRoot = $env:MISE_CONFIG_ROOT

function Invoke-AndroidGradle {
    Push-Location (Join-Path $script:CinelisRoot 'android')
    try {
        $wrapper = if ($IsWindows -or $env:OS -eq 'Windows_NT') { '.\gradlew.bat' } else { './gradlew' }
        & $wrapper @args
        if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
    } finally { Pop-Location }
}

function Get-AndroidDevices {
    @(adb devices -l | Select-Object -Skip 1 | Where-Object { $_ -match '^\S+\s+\S+' } | ForEach-Object {
        $parts = $_ -split '\s+'
        [pscustomobject]@{ Serial = $parts[0]; State = $parts[1]; Label = ($parts[0]) }
    })
}

function Show-AndroidDevices {
    Write-Output 'Connected Android devices:'
    $devices = @(Get-AndroidDevices)
    if ($devices.Count -eq 0) { Write-Output '  No connected devices.' }
    foreach ($device in $devices) { Write-Output ('  {0,-28} {1}' -f $device.Label, $device.State) }
    Write-Output ''
    Write-Output 'Configured Android Virtual Devices:'
    if (Get-Command emulator -ErrorAction SilentlyContinue) { emulator -list-avds } else { Write-Output 'Android emulator is not installed.' }
}

function Select-AndroidDevice([string]$Requested) {
    $devices = @(Get-AndroidDevices | Where-Object { $_.State -eq 'device' })
    if ($Requested) {
        $match = $devices | Where-Object { $_.Serial -eq $Requested }
        if (-not $match) { throw "Device $Requested was not found or is not online." }
        return $Requested
    }
    if ($devices.Count -eq 1) { return $devices[0].Serial }
    if ($devices.Count -eq 0) { throw 'No authorized Android device is connected.' }
    throw 'Multiple Android devices are connected; pass --device <serial>.'
}

function Choose-AndroidTarget([string]$RequestedDevice, [string]$RequestedAvd) {
    if ($RequestedDevice -and $RequestedAvd) { throw 'Choose either --device or --avd, not both.' }
    if ($RequestedDevice) { return "device:$((Select-AndroidDevice $RequestedDevice))" }
    if ($RequestedAvd) { return "avd:$RequestedAvd" }

    $targets = @()
    foreach ($device in @(Get-AndroidDevices | Where-Object { $_.State -eq 'device' })) { $targets += "device:$($device.Serial)" }
    if (Get-Command emulator -ErrorAction SilentlyContinue) {
        foreach ($avd in @(emulator -list-avds)) { if ($avd) { $targets += "avd:$avd" } }
    }
    if ($targets.Count -eq 0) { throw 'No connected devices or configured AVDs were found.' }
    if ($targets.Count -eq 1) { return $targets[0] }
    for ($index = 0; $index -lt $targets.Count; $index++) { Write-Host ("{0}: {1}" -f ($index + 1), $targets[$index]) }
    $selection = Read-Host 'Select an Android target number'
    $number = 0
    if (-not [int]::TryParse($selection, [ref]$number) -or $number -lt 1 -or $number -gt $targets.Count) { throw 'Invalid target selection; pass --device or --avd.' }
    return $targets[$number - 1]
}

function Start-AndroidAvd([string]$AvdName) {
    if (-not (Get-Command emulator -ErrorAction SilentlyContinue)) { throw 'The Android emulator executable is not available.' }
    if (-not (@(emulator -list-avds) -contains $AvdName)) { throw "AVD $AvdName was not found." }
    $running = @(adb devices | Select-String '^emulator-\d+\s+device$')
    foreach ($line in $running) {
        $serial = ($line.ToString() -split '\s+')[0]
        $name = (adb -s $serial emu avd name 2>$null | Select-String '^AVD name: ' | ForEach-Object { $_.ToString().Substring(10) })
        if ($name -eq $AvdName) { return $serial }
    }
    Start-Process emulator -ArgumentList @('-avd', $AvdName) -WindowStyle Hidden
    Write-Warning "Starting AVD $AvdName; waiting for Android to finish booting..."
    for ($attempt = 0; $attempt -lt 120; $attempt++) {
        foreach ($line in @(adb devices | Select-String '^emulator-\d+\s+device$')) {
            $serial = ($line.ToString() -split '\s+')[0]
            if ((adb -s $serial shell getprop sys.boot_completed 2>$null).Trim() -eq '1') { return $serial }
        }
        Start-Sleep -Seconds 1
    }
    throw "Timed out waiting for AVD $AvdName."
}

function Install-AndroidApk([string]$Serial, [string]$Apk) {
    if (-not (Test-Path $Apk)) { throw "APK not found: $Apk" }
    & adb -s $Serial install -r $Apk
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

function Launch-AndroidApp([string]$Serial) { & adb -s $Serial shell am start -n $script:CinelisActivity }
function Stop-AndroidApp([string]$Serial) { & adb -s $Serial shell am force-stop $script:CinelisApplicationId }
function Uninstall-AndroidApp([string]$Serial) { & adb -s $Serial uninstall $script:CinelisApplicationId }

function Stream-AndroidLogs([string]$Serial, [string]$Priority) {
    $pid = (adb -s $Serial shell pidof -s $script:CinelisApplicationId 2>$null).Trim()
    if ($pid) { & adb -s $Serial logcat --pid=$pid } else { & adb -s $Serial logcat -s "CineLis:$Priority" 'AndroidRuntime:E' }
}
