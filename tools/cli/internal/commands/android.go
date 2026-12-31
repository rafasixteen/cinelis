package commands

import (
	"context"

	"github.com/rafasixteen/cinelis/tools/cli/internal/android"
	"github.com/rafasixteen/cinelis/tools/cli/internal/helpers"
	"github.com/spf13/cobra"
)

func androidBackend(cmd *cobra.Command) (*android.Backend, error) {
	root, err := helpers.ProjectRoot()
	if err != nil {
		return nil, err
	}

	return &android.Backend{
		Root: root,
		In:   cmd.InOrStdin(),
		Out:  cmd.OutOrStdout(),
		Err:  cmd.ErrOrStderr(),
	}, nil
}

func newAndroidCommand() *cobra.Command {
	root := &cobra.Command{
		Use:   "android",
		Short: "Manage the Android development workflow",
		RunE: func(cmd *cobra.Command, _ []string) error {
			return cmd.Help()
		},
	}

	root.AddCommand(
		newAndroidTask("setup", "Install Android SDK packages and accept licenses", (*android.Backend).Setup),
		newAndroidTask("doctor", "Check Android development tooling", (*android.Backend).Doctor),
	)

	var checkFormatting bool
	format := &cobra.Command{
		Use:   "fmt",
		Short: "Format Android Java sources",
		Example: helpers.CommandExamples(
			"cinelis android fmt",
			"cinelis android fmt --check",
		),
		Args: cobra.NoArgs,
		RunE: func(cmd *cobra.Command, _ []string) error {
			b, err := androidBackend(cmd)
			if err != nil {
				return err
			}

			return b.Format(cmd.Context(), checkFormatting)
		},
	}

	format.Flags().BoolVar(&checkFormatting, "check", false, "Check formatting without modifying Java files")

	root.AddCommand(format)

	var release bool
	build := &cobra.Command{
		Use:   "build [-- gradle args...]",
		Short: "Build the Android APK",
		Example: helpers.CommandExamples(
			"cinelis android build",
			"cinelis android build --release",
			"cinelis android build --release -- --stacktrace --info",
		),
		RunE: func(cmd *cobra.Command, args []string) error {
			b, err := androidBackend(cmd)
			if err != nil {
				return err
			}

			_, err = b.Build(cmd.Context(), release, args)
			return err
		},
	}

	build.Flags().BoolVarP(&release, "release", "r", false, "Build the unsigned release variant")

	root.AddCommand(build)

	var installDevice string
	install := &cobra.Command{
		Use:   "install",
		Short: "Build and install the debug APK",
		Args:  cobra.NoArgs,
		RunE: func(cmd *cobra.Command, _ []string) error {
			b, err := androidBackend(cmd)
			if err != nil {
				return err
			}

			return b.Install(cmd.Context(), installDevice)
		},
	}

	install.Flags().StringVarP(&installDevice, "device", "d", "", "Target Android device serial")

	root.AddCommand(install)

	var reverseDevice string
	var devicePort int
	var hostPort int
	reverse := &cobra.Command{
		Use:   "reverse",
		Short: "Forward an Android device port to the development host",
		Example: helpers.CommandExamples(
			"cinelis android reverse",
			"cinelis android reverse -dp 3001 -hp 3001",
			"cinelis android reverse --device-port 3001 --host-port 3001",
			"cinelis android reverse --device emulator-5554 --device-port 8080 --host-port 80",
		),
		Args: cobra.NoArgs,
		RunE: func(cmd *cobra.Command, _ []string) error {
			b, err := androidBackend(cmd)
			if err != nil {
				return err
			}

			return b.Reverse(cmd.Context(), reverseDevice, devicePort, hostPort)
		},
	}

	reverse.Flags().StringVarP(&reverseDevice, "device", "d", "", "Target Android device serial")
	reverse.Flags().IntVar(&devicePort, "device-port", 8080, "TCP port on the Android device (alias: -dp)")
	reverse.Flags().IntVar(&hostPort, "host-port", 80, "TCP port on the development host (alias: -hp)")

	root.AddCommand(reverse)

	var opts android.RunOptions
	var debug bool
	run := &cobra.Command{
		Use:   "run [-- gradle args...]",
		Short: "Build, install, and launch the app",
		Example: helpers.CommandExamples(
			"cinelis android run",
			"cinelis android run --device emulator-5554",
			"cinelis android run --avd Pixel_8_API_37",
			"cinelis android run --debug --device emulator-5554 -- --stacktrace",
		),
		RunE: func(cmd *cobra.Command, args []string) error {
			b, err := androidBackend(cmd)
			if err != nil {
				return err
			}

			opts.GradleArgs = args
			return b.Run(cmd.Context(), opts)
		},
	}

	run.Flags().StringVarP(&opts.Device, "device", "d", "", "Target Android device serial")
	run.Flags().StringVarP(&opts.AVD, "avd", "a", "", "Start and target an Android Virtual Device")
	run.Flags().BoolVar(&opts.Release, "release", false, "Build the unsigned release variant")
	run.Flags().BoolVar(&debug, "debug", false, "Build the debug variant")

	run.MarkFlagsMutuallyExclusive("debug", "release")
	run.MarkFlagsMutuallyExclusive("device", "avd")

	root.AddCommand(run)

	var uninstallDevice string
	uninstall := &cobra.Command{
		Use:   "uninstall",
		Short: "Uninstall the app and its data",
		Args:  cobra.NoArgs,
		RunE: func(cmd *cobra.Command, _ []string) error {
			b, err := androidBackend(cmd)
			if err != nil {
				return err
			}

			return b.Uninstall(cmd.Context(), uninstallDevice)
		},
	}

	uninstall.Flags().StringVarP(&uninstallDevice, "device", "d", "", "Target Android device serial")

	root.AddCommand(uninstall)

	return root
}

func newAndroidTask(name, summary string, run func(*android.Backend, context.Context) error) *cobra.Command {
	return &cobra.Command{
		Use:   name,
		Short: summary,
		Args:  cobra.NoArgs,
		RunE: func(cmd *cobra.Command, _ []string) error {
			backend, err := androidBackend(cmd)
			if err != nil {
				return err
			}

			return run(backend, cmd.Context())
		},
	}
}
