package android

import (
	"bufio"
	"context"
	"errors"
	"fmt"
	"os"
	"strconv"
	"strings"
)

const (
	deviceTarget      = "device"
	avdTarget         = "avd"
	onlineDeviceState = "device"
)

type device struct {
	serial string
	state  string
}

func (b *Backend) devices(ctx context.Context) ([]device, error) {
	out, err := b.output(ctx, "adb", "devices", "-l")
	if err != nil {
		return nil, fmt.Errorf("list devices: %w", err)
	}

	// adb prints a header and can print daemon startup messages before the device rows.
	var result []device
	for line := range strings.SplitSeq(out, "\n") {
		fields := strings.Fields(line)

		if len(fields) >= 2 && fields[0] != "List" && fields[0] != "*" {
			result = append(result, device{serial: fields[0], state: fields[1]})
		}
	}

	return result, nil
}

func onlineSerials(devices []device) []string {
	var serials []string
	for _, d := range devices {
		if d.state == onlineDeviceState {
			serials = append(serials, d.serial)
		}
	}

	return serials
}

func (b *Backend) selectDevice(ctx context.Context, requested string) (string, error) {
	devices, err := b.devices(ctx)
	if err != nil {
		return "", err
	}

	if requested != "" {
		for _, d := range devices {
			if d.serial != requested {
				continue
			}

			if d.state != onlineDeviceState {
				return "", fmt.Errorf("device %s is %s; it must be authorized and online", requested, d.state)
			}

			return requested, nil
		}

		return "", fmt.Errorf("device %s was not found", requested)
	}

	online := onlineSerials(devices)

	switch len(online) {
	case 0:
		return "", errors.New("no authorized Android device is connected")
	case 1:
		return online[0], nil
	default:
		return "", errors.New("multiple Android devices are connected; pass --device <serial>")
	}
}

type target struct {
	kind  string
	value string
}

func (b *Backend) chooseTarget(ctx context.Context, options RunOptions) (target, error) {
	switch {
	case options.Device != "" && options.AVD != "":
		return target{}, errors.New("choose either --device or --avd, not both")
	case options.Device != "":
		serial, err := b.selectDevice(ctx, options.Device)
		return target{
			kind:  deviceTarget,
			value: serial,
		}, err
	case options.AVD != "":
		return target{
			kind:  avdTarget,
			value: options.AVD,
		}, nil
	}

	devices, err := b.devices(ctx)
	if err != nil {
		return target{}, err
	}

	var targets []target
	for _, serial := range onlineSerials(devices) {
		targets = append(targets, target{
			kind:  deviceTarget,
			value: serial,
		})
	}

	// The emulator is optional when working with a connected device.
	if hasCommand("emulator") {
		names, err := b.avds(ctx)
		if err != nil {
			return target{}, err
		}

		for _, name := range names {
			targets = append(targets, target{
				kind:  avdTarget,
				value: name,
			})
		}
	}

	switch len(targets) {
	case 0:
		return target{}, errors.New("no connected devices or configured AVDs were found")
	case 1:
		return targets[0], nil
	default:
		return b.promptTarget(targets)
	}
}

func (b *Backend) promptTarget(targets []target) (target, error) {
	in, inOK := b.In.(*os.File)
	out, outOK := b.Out.(*os.File)
	if !inOK || !outOK || !isTerminal(in) || !isTerminal(out) {
		return target{}, errors.New("target selection requires an interactive terminal; use --device or --avd")
	}

	fmt.Fprintln(b.Err, "Available Android targets:")
	for i, t := range targets {
		fmt.Fprintf(b.Err, "  %d) %s:%s\n", i+1, t.kind, t.value)
	}

	fmt.Fprint(b.Err, "Select an Android target number: ")
	line, err := bufio.NewReader(b.In).ReadString('\n')
	if err != nil {
		return target{}, err
	}

	n, err := strconv.Atoi(strings.TrimSpace(line))
	if err != nil || n < 1 || n > len(targets) {
		return target{}, errors.New("invalid target selection")
	}

	return targets[n-1], nil
}

func isTerminal(f *os.File) bool {
	info, err := f.Stat()
	return err == nil && info.Mode()&os.ModeCharDevice != 0
}
