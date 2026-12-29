package android

import (
	"context"
	"fmt"
	"os"
	"os/exec"
	"slices"
	"strings"
	"time"
)

func (b *Backend) avds(ctx context.Context) ([]string, error) {
	out, err := b.output(ctx, "emulator", "-list-avds")
	if err != nil {
		return nil, err
	}

	var names []string
	for line := range strings.SplitSeq(out, "\n") {
		if name := strings.TrimSpace(line); name != "" {
			names = append(names, name)
		}
	}

	return names, nil
}

// avdSerial matches a configured AVD name to the serial adb assigned to a running emulator.
func (b *Backend) avdSerial(ctx context.Context, name string) (string, error) {
	devices, err := b.devices(ctx)
	if err != nil {
		return "", err
	}

	for _, d := range devices {
		if d.state != onlineDeviceState || !strings.HasPrefix(d.serial, "emulator-") {
			continue
		}

		out, err := b.output(ctx, "adb", "-s", d.serial, "emu", "avd", "name")
		if err != nil {
			continue
		}

		for line := range strings.SplitSeq(out, "\n") {
			line = strings.TrimSpace(strings.TrimPrefix(strings.TrimSpace(line), "AVD name:"))
			if line == name {
				return d.serial, nil
			}
		}
	}

	return "", nil
}

func (b *Backend) startAVD(ctx context.Context, name string) (string, error) {
	names, err := b.avds(ctx)
	if err != nil {
		return "", fmt.Errorf("list Android virtual devices: %w", err)
	}
	if !slices.Contains(names, name) {
		return "", fmt.Errorf("AVD %s was not found", name)
	}

	serial, err := b.avdSerial(ctx, name)
	if err != nil || serial != "" {
		return serial, err
	}

	log, err := os.CreateTemp("", "cinelis-emulator-*.log")
	if err != nil {
		return "", err
	}

	// Let the emulator outlive the CLI and capture its output for boot failures.
	c := exec.Command("emulator", "-avd", name)
	c.Dir = b.Root
	c.Stdout, c.Stderr = log, log

	err = c.Start()
	log.Close()
	if err != nil {
		return "", err
	}
	_ = c.Process.Release()

	fmt.Fprintf(b.Err, "Starting AVD %s; waiting for Android to finish booting...\n", name)
	return b.waitForBoot(ctx, name, log.Name())
}

func (b *Backend) waitForBoot(ctx context.Context, name, logPath string) (string, error) {
	// Apply the deadline to adb calls as well as the interval between retries.
	bootCtx, cancel := context.WithTimeout(ctx, 2*time.Minute)
	defer cancel()

	ticker := time.NewTicker(time.Second)
	defer ticker.Stop()

	for {
		serial, err := b.avdSerial(bootCtx, name)
		if err == nil && serial != "" {
			// adb can report an online emulator before Android is ready for app installation.
			boot, err := b.output(bootCtx, "adb", "-s", serial, "shell", "getprop", "sys.boot_completed")
			if err == nil && strings.TrimSpace(boot) == "1" {
				return serial, nil
			}
		}

		select {
		case <-bootCtx.Done():
			if err := ctx.Err(); err != nil {
				return "", err
			}

			return "", fmt.Errorf("timed out waiting for AVD %s; emulator log: %s", name, logPath)
		case <-ticker.C:
		}
	}
}
