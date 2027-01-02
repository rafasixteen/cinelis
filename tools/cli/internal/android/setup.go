package android

import (
	"context"
	"errors"
	"fmt"
	"os"
)

// Setup installs the SDK packages configured by mise and prompts for license acceptance.
func (b *Backend) Setup(ctx context.Context) error {
	sdk := sdkRoot()
	api, tools := os.Getenv("ANDROID_API_LEVEL"), os.Getenv("ANDROID_BUILD_TOOLS")
	if sdk == "" || api == "" || tools == "" {
		return errors.New("ANDROID_HOME or ANDROID_SDK_ROOT, ANDROID_API_LEVEL, and ANDROID_BUILD_TOOLS must be set (activate mise)")
	}

	root := "--sdk_root=" + sdk
	install := toolCommand(ctx, "sdkmanager", root, "platform-tools", "platforms/android-"+api+".0", "build-tools/"+tools)
	if err := b.configureCommand(install).Run(); err != nil {
		return err
	}

	fmt.Fprintln(b.Out, "Android SDK licenses are interactive; answer them in the prompt.")
	return b.configureCommand(toolCommand(ctx, "sdkmanager", root, "--licenses")).Run()
}
