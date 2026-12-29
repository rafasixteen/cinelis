package android

import (
	"context"
	"os"
	"os/exec"
	"path/filepath"
)

func sdkRoot() string {
	if sdk := os.Getenv("ANDROID_HOME"); sdk != "" {
		return sdk
	}

	return os.Getenv("ANDROID_SDK_ROOT")
}

func hasCommand(name string) bool {
	_, err := exec.LookPath(name)
	return err == nil
}

func (b *Backend) command(ctx context.Context, name string, args ...string) *exec.Cmd {
	return b.configureCommand(exec.CommandContext(ctx, name, args...))
}

func (b *Backend) configureCommand(c *exec.Cmd) *exec.Cmd {
	c.Dir = b.Root
	c.Stdin = b.In
	c.Stdout = b.Out
	c.Stderr = b.Err
	return c
}

func (b *Backend) output(ctx context.Context, name string, args ...string) (string, error) {
	c := b.command(ctx, name, args...)
	c.Stdout = nil

	data, err := c.Output()
	return string(data), err
}

func (b *Backend) gradleCommand(ctx context.Context, args ...string) *exec.Cmd {
	dir := filepath.Join(b.Root, "android")
	wrapper := filepath.Join(dir, gradleWrapper)

	c := b.configureCommand(toolCommand(ctx, wrapper, args...))
	c.Dir = dir
	return c
}
