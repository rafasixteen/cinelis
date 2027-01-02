package android

import (
	"context"
	"fmt"
)

// Reverse forwards a TCP port on a connected Android device to a host port.
func (b *Backend) Reverse(ctx context.Context, requested string, devicePort, hostPort int) error {
	if devicePort < 1 || devicePort > 65535 {
		return fmt.Errorf("device port must be between 1 and 65535")
	}
	if hostPort < 1 || hostPort > 65535 {
		return fmt.Errorf("host port must be between 1 and 65535")
	}

	serial, err := b.selectDevice(ctx, requested)
	if err != nil {
		return err
	}

	deviceSocket := fmt.Sprintf("tcp:%d", devicePort)
	hostSocket := fmt.Sprintf("tcp:%d", hostPort)
	if err := b.command(ctx, "adb", "-s", serial, "reverse", deviceSocket, hostSocket).Run(); err != nil {
		return fmt.Errorf("reverse %s to %s on %s: %w", deviceSocket, hostSocket, serial, err)
	}

	fmt.Fprintf(b.Out, "Forwarding %s on %s to host %s.\n", deviceSocket, serial, hostSocket)
	return nil
}
