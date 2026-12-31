// Package android implements the Android developer workflow independently of the CLI.
package android

import (
	"context"
	"fmt"
	"io"
	"os"
	"strings"
)

const (
	applicationID     = "com.cinelis.app"
	launcherComponent = applicationID + "/cinelis.MainActivity"
)

// Backend runs Android tools from the repository at Root using the caller's streams.
type Backend struct {
	Root string
	In   io.Reader
	Out  io.Writer
	Err  io.Writer
}

// RunOptions controls how Run selects a device and builds the APK.
type RunOptions struct {
	// Device is an adb serial. AVD is an Android Virtual Device name.
	// Set at most one. With both empty, Run discovers the available targets.
	Device string
	AVD    string

	// Release selects the release variant. The default is debug.
	Release bool

	// GradleArgs are passed after the assemble task.
	GradleArgs []string
}

// Install builds the debug APK and replaces the app on an online device.
// An empty requested serial requires exactly one online device.
func (b *Backend) Install(ctx context.Context, requested string) error {
	apk, err := b.Build(ctx, false, nil)
	if err != nil {
		return err
	}

	serial, err := b.selectDevice(ctx, requested)
	if err != nil {
		return err
	}

	if err := b.install(ctx, serial, apk); err != nil {
		return err
	}

	fmt.Fprintf(b.Out, "Installed %s on %s.\n", applicationID, serial)
	return nil
}

// Run selects a target, builds the APK, and installs and launches the app.
// When the target is an AVD, Run starts it after the build if needed.
func (b *Backend) Run(ctx context.Context, options RunOptions) error {
	t, err := b.chooseTarget(ctx, options)
	if err != nil {
		return err
	}

	apk, err := b.Build(ctx, options.Release, options.GradleArgs)
	if err != nil {
		return err
	}

	serial := t.value
	if t.kind == avdTarget {
		serial, err = b.startAVD(ctx, t.value)
		if err != nil {
			return err
		}
	}

	if err := b.install(ctx, serial, apk); err != nil {
		return err
	}

	return b.launch(ctx, serial)
}

// Uninstall removes the app and its data from an online device.
// An empty requested serial requires exactly one online device.
func (b *Backend) Uninstall(ctx context.Context, requested string) error {
	serial, err := b.selectDevice(ctx, requested)
	if err != nil {
		return err
	}

	fmt.Fprintf(b.Out, "Uninstalling %s from %s will remove its application data.\n", applicationID, serial)
	return b.command(ctx, "adb", "-s", serial, "uninstall", applicationID).Run()
}

func (b *Backend) install(ctx context.Context, serial, apk string) error {
	if _, err := os.Stat(apk); err != nil {
		return fmt.Errorf("APK not found: %s: %w", apk, err)
	}

	return b.command(ctx, "adb", "-s", serial, "install", "-r", apk).Run()
}

func (b *Backend) launch(ctx context.Context, serial string) error {
	output, err := b.output(ctx, "adb", "-s", serial, "shell", "am", "start", "-W", "-n", launcherComponent)
	fmt.Fprint(b.Out, output)
	if err != nil {
		return fmt.Errorf("launch %s on %s: %w", applicationID, serial, err)
	}

	// Activity Manager can print a launch error while adb still exits with code zero.
	for line := range strings.SplitSeq(output, "\n") {
		if strings.TrimSpace(line) == "Status: ok" {
			fmt.Fprintf(b.Out, "Launched %s on %s.\n", applicationID, serial)
			return nil
		}
	}

	return fmt.Errorf("Android did not confirm launch of %s on %s", applicationID, serial)
}
