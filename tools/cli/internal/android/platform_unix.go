//go:build !windows

package android

import (
	"context"
	"os/exec"
)

const gradleWrapper = "gradlew"

func toolCommand(ctx context.Context, name string, args ...string) *exec.Cmd {
	return exec.CommandContext(ctx, name, args...)
}
