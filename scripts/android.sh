#!/usr/bin/env bash

if [[ "${CINELIS_ANDROID_SCRIPT_LOADED:-false}" == "true" ]]; then
    return 0
fi

CINELIS_ANDROID_SCRIPT_LOADED=true
CINELIS_APPLICATION_ID="com.cinelis.app"
CINELIS_ACTIVITY="cinelis/.MainActivity"

android_root() {
    printf '%s\n' "${MISE_CONFIG_ROOT:?Run this task through mise}"
}

android_gradle() {
    local root
    root="$(android_root)"
    (
        cd "$root/android" || exit 1
        ./gradlew "$@"
    )
}

android_parse_gradle_args() {
    local encoded_args="${1:-}"
    gradle_args=()
    if [[ -n "$encoded_args" ]]; then
        eval "gradle_args=($encoded_args)"
    fi
    if ((${#gradle_args[@]} > 0)) && [[ "${gradle_args[0]}" == "@" || "${gradle_args[0]}" == "--" ]]; then
        gradle_args=("${gradle_args[@]:1}")
    fi
}

android_connected_rows() {
    adb devices -l | awk 'NR > 1 && NF >= 2 { print $1 "\t" $2 }'
}

android_pretty_device_name() {
    local serial="$1"
    local model
    model="$(adb devices -l | awk -v serial="$serial" '
		$1 == serial {
			for (field = 3; field <= NF; field++) {
				if ($field ~ /^model:/) {
					sub(/^model:/, "", $field)
					gsub(/_/, " ", $field)
					print $field
					exit
				}
			}
		}
	')"
    printf '%s\n' "${model:-$serial}"
}

android_list_devices() {
    local serial state label
    local found=false

    printf 'Connected Android devices:\n'
    while IFS=$'\t' read -r serial state; do
        [[ -n "$serial" ]] || continue
        found=true
        label="$(android_pretty_device_name "$serial")"
        printf '  %-28s %s\n' "$label" "$state"
    done < <(android_connected_rows)
    if [[ "$found" == false ]]; then
        printf '  No connected devices.\n'
    fi

    printf '\nConfigured Android Virtual Devices:\n'
    if command -v emulator >/dev/null 2>&1; then
        emulator -list-avds || true
    else
        printf 'Android emulator is not installed.\n'
    fi
}

android_select_device() {
    local requested="${1:-}"
    local serial state
    local devices=()

    while IFS=$'\t' read -r serial state; do
        if [[ "$serial" == "$requested" && -n "$requested" ]]; then
            [[ "$state" == device ]] || {
                printf 'Device %s is %s; it must be authorized and online.\n' "$requested" "$state" >&2
                return 1
            }
            printf '%s\n' "$requested"
            return 0
        fi
        [[ "$state" == device ]] && devices+=("$serial")
    done < <(android_connected_rows)

    if [[ -n "$requested" ]]; then
        printf 'Device %s was not found.\n' "$requested" >&2
        adb devices -l >&2
        return 1
    fi

    case "${#devices[@]}" in
        0)
            printf 'No authorized Android device is connected.\n' >&2
            adb devices -l >&2
            return 1
            ;;
        1)
            printf '%s\n' "${devices[0]}"
            ;;
        *)
            printf 'Multiple Android devices are connected; pass --device <serial>.\n' >&2
            adb devices -l >&2
            return 1
            ;;
    esac
}

android_avd_running_serial() {
    local requested="$1"
    local serial avd_name
    while read -r serial; do
        [[ -n "$serial" ]] || continue
        avd_name="$(adb -s "$serial" emu avd name 2>/dev/null | sed -n 's/^AVD name: //p' | head -n 1 | tr -d '\r')"
        [[ "$avd_name" == "$requested" ]] && {
            printf '%s\n' "$serial"
            return 0
        }
    done < <(adb devices | awk '$1 ~ /^emulator-/ && $2 == "device" { print $1 }')
    return 1
}

android_choose_target() {
    local requested_device="${1:-}"
    local requested_avd="${2:-}"
    local serial avd_name selection
    local targets=()

    if [[ -n "$requested_device" && -n "$requested_avd" ]]; then
        printf 'Choose either --device or --avd, not both.\n' >&2
        return 1
    fi
    if [[ -n "$requested_device" ]]; then
        printf 'device:%s\n' "$(android_select_device "$requested_device")"
        return 0
    fi
    if [[ -n "$requested_avd" ]]; then
        printf 'avd:%s\n' "$requested_avd"
        return 0
    fi

    while IFS=$'\t' read -r serial _; do
        [[ -n "$serial" ]] || continue
        targets+=("device:$serial")
    done < <(android_connected_rows | awk '$2 == "device"')
    if command -v emulator >/dev/null 2>&1; then
        while read -r avd_name; do
            [[ -n "$avd_name" ]] && targets+=("avd:$avd_name")
        done < <(emulator -list-avds)
    fi

    if ((${#targets[@]} == 0)); then
        printf 'No connected devices or configured AVDs were found.\n' >&2
        return 1
    fi
    if ((${#targets[@]} == 1)); then
        printf '%s\n' "${targets[0]}"
        return 0
    fi
    if [[ ! -t 0 || ! -t 1 ]]; then
        printf 'Target selection requires an interactive terminal. Use --device or --avd.\n' >&2
        return 1
    fi

    printf 'Available Android targets:\n' >&2
    select selection in "${targets[@]}"; do
        if [[ -n "$selection" ]]; then
            printf '%s\n' "$selection"
            return 0
        fi
        printf 'Invalid selection. Choose a number.\n' >&2
    done
}

android_start_avd() {
    local avd_name="$1"
    local serial candidate boot_state log_file attempt

    command -v emulator >/dev/null 2>&1 || {
        printf 'The Android emulator executable is not available.\n' >&2
        return 1
    }
    emulator -list-avds | grep -Fxq "$avd_name" || {
        printf 'AVD %s was not found.\n' "$avd_name" >&2
        return 1
    }
    if serial="$(android_avd_running_serial "$avd_name")"; then
        printf '%s\n' "$serial"
        return 0
    fi

    log_file="${TMPDIR:-/tmp}/cinelis-${avd_name//[^[:alnum:]._-]/_}.log"
    emulator -avd "$avd_name" >"$log_file" 2>&1 &
    printf 'Starting AVD %s; waiting for Android to finish booting...\n' "$avd_name" >&2
    for ((attempt = 0; attempt < 120; attempt++)); do
        while read -r candidate; do
            [[ -n "$candidate" ]] || continue
            boot_state="$(adb -s "$candidate" shell getprop sys.boot_completed 2>/dev/null | tr -d '\r')"
            if [[ "$boot_state" == 1 ]]; then
                printf '%s\n' "$candidate"
                return 0
            fi
        done < <(adb devices | awk '$1 ~ /^emulator-/ && $2 == "device" { print $1 }')
        sleep 1
    done
    printf 'Timed out waiting for AVD %s. Emulator log: %s\n' "$avd_name" "$log_file" >&2
    return 1
}

android_install_apk() {
    local serial="$1"
    local apk="$2"
    [[ -f "$apk" ]] || {
        printf 'APK not found: %s\n' "$apk" >&2
        return 1
    }
    adb -s "$serial" install -r "$apk"
}

android_launch_app() {
    adb -s "$1" shell am start -n "$CINELIS_ACTIVITY"
}

android_stream_logs() {
    local serial="$1"
    local priority="${2:-V}"
    local pid
    pid="$(adb -s "$serial" shell pidof -s "$CINELIS_APPLICATION_ID" 2>/dev/null | tr -d '\r' || true)"
    if [[ -n "$pid" ]]; then
        adb -s "$serial" logcat --pid="$pid"
    else
        adb -s "$serial" logcat -s "CineLis:$priority" "AndroidRuntime:E"
    fi
}

android_stop_app() {
    adb -s "$1" shell am force-stop "$CINELIS_APPLICATION_ID"
}

android_uninstall_app() {
    adb -s "$1" uninstall "$CINELIS_APPLICATION_ID"
}
