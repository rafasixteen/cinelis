package android

import (
	"context"
	"fmt"
	"os"
	"path/filepath"
	"strings"
)

// Doctor reports the Android toolchain status and returns an error if a required check fails.
func (b *Backend) Doctor(ctx context.Context) error {
	sdk := sdkRoot()

	fmt.Fprintln(b.Out, "CineLis Android development environment")
	fmt.Fprintf(b.Out, "  SDK      %s\n", sdk)

	failures := 0
	report := func(label string, passed bool) {
		status := "OK"
		if !passed {
			status = "MISSING"
			failures++
		}

		fmt.Fprintf(b.Out, "  %-9s%s\n", status, label)
	}

	wrapperInfo, err := os.Stat(filepath.Join(b.Root, "android", gradleWrapper))
	report("Gradle Wrapper", err == nil && !wrapperInfo.IsDir())
	report("Android SDK directory", sdk != "" && isDirectory(sdk))
	report("sdkmanager", hasCommand("sdkmanager"))
	report("adb", hasCommand("adb"))

	apiLevel := os.Getenv("ANDROID_API_LEVEL")
	platform := "android-" + apiLevel + ".0"
	platformDir := filepath.Join(sdk, "platforms", platform)
	report("Android platform "+platform, sdk != "" && apiLevel != "" && isDirectory(platformDir))

	buildTools := os.Getenv("ANDROID_BUILD_TOOLS")
	buildToolsDir := filepath.Join(sdk, "build-tools", buildTools)
	report("Android build tools "+buildTools, sdk != "" && buildTools != "" && isDirectory(buildToolsDir))

	version, err := b.gradleVersion(ctx)
	report("Gradle Wrapper execution", err == nil)
	if version != "" {
		fmt.Fprintf(b.Out, "           %s\n", version)
	}

	if hasCommand("emulator") {
		fmt.Fprintln(b.Out, "  OK       Android emulator (optional)")
	} else {
		fmt.Fprintln(b.Out, "  OPTIONAL Android emulator is not installed")
	}

	if failures > 0 {
		return fmt.Errorf("doctor found %d required issue(s); run cinelis android setup", failures)
	}

	fmt.Fprintln(b.Out, "\nDoctor checks passed.")
	return nil
}

func (b *Backend) gradleVersion(ctx context.Context) (string, error) {
	gradle := b.gradleCommand(ctx, "--version")
	gradle.Stdout = nil

	output, err := gradle.Output()
	if err != nil {
		return "", err
	}

	for line := range strings.SplitSeq(string(output), "\n") {
		if strings.HasPrefix(line, "Gradle ") {
			return strings.TrimSpace(line), nil
		}
	}

	return "", nil
}

func isDirectory(path string) bool {
	info, err := os.Stat(path)
	return err == nil && info.IsDir()
}
