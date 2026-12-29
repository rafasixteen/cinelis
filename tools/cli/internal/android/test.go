package android

import "context"

// Test runs the debug unit tests without a device.
func (b *Backend) Test(ctx context.Context) error {
	return b.gradleCommand(ctx, ":app:testDebugUnitTest").Run()
}
