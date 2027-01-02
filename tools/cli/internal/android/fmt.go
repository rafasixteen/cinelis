package android

import "context"

// Format applies the project's Java formatting rules or checks them without editing files.
func (b *Backend) Format(ctx context.Context, check bool) error {
	task := ":spotlessJavaApply"
	if check {
		task = ":spotlessJavaCheck"
	}

	return b.gradleCommand(ctx, task).Run()
}
