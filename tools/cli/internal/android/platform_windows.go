package android

import (
	"context"
	"os/exec"
)

const gradleWrapper = "gradlew.bat"

// On Windows, the Gradle wrapper and SDK manager are batch files.
func toolCommand(ctx context.Context, name string, args ...string) *exec.Cmd {
	return exec.CommandContext(ctx, "cmd", append([]string{"/c", name}, args...)...)
}
