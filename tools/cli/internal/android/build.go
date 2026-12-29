package android

import (
	"context"
	"fmt"
	"os"
	"path/filepath"
	"strings"
)

// Build assembles the requested APK variant, lists its APK outputs, and returns
// the expected install path. Additional args are forwarded to Gradle.
func (b *Backend) Build(ctx context.Context, release bool, args []string) (string, error) {
	variant, task := "debug", ":app:assembleDebug"
	if release {
		variant, task = "release", ":app:assembleRelease"
	}

	if err := b.gradleCommand(ctx, append([]string{task}, args...)...).Run(); err != nil {
		return "", err
	}

	dir := filepath.Join(b.Root, "android", "app", "build", "outputs", "apk", variant)
	entries, err := os.ReadDir(dir)
	if err != nil {
		return "", fmt.Errorf("read APK output: %w", err)
	}

	fmt.Fprintln(b.Out, "APK output:")
	for _, entry := range entries {
		if !entry.IsDir() && strings.HasSuffix(entry.Name(), ".apk") {
			fmt.Fprintln(b.Out, filepath.Join(dir, entry.Name()))
		}
	}

	return filepath.Join(dir, "app-"+variant+".apk"), nil
}
