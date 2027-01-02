package commands

import (
	"github.com/rafasixteen/cinelis/tools/cli/internal/helpers"
	"github.com/spf13/cobra"
)

func newDevCommand() *cobra.Command {
	dev := &cobra.Command{
		Use:   "dev",
		Short: "Run the development environment",
		Example: helpers.CommandExamples(
			"cinelis dev",
			"cinelis dev attach",
			"cinelis dev restart",
		),
		Args: cobra.NoArgs,
		RunE: runDev,
	}

	dev.AddCommand(
		&cobra.Command{
			Use:   "run",
			Short: "Start the development stack and attach to dekit (default)",
			Args:  cobra.NoArgs,
			RunE:  runDev,
		},
		&cobra.Command{
			Use:   "attach",
			Short: "Attach to dekit",
			Args:  cobra.NoArgs,
			RunE: func(cmd *cobra.Command, _ []string) error {
				return helpers.RunProjectCommand(cmd, "dekit", "attach")
			},
		},
		&cobra.Command{
			Use:   "stop",
			Short: "Stop dekit and the development stack",
			Args:  cobra.NoArgs,
			RunE: func(cmd *cobra.Command, _ []string) error {
				return stopDev(cmd)
			},
		},
		&cobra.Command{
			Use:   "restart",
			Short: "Restart the development stack and attach to dekit",
			Args:  cobra.NoArgs,
			RunE: func(cmd *cobra.Command, args []string) error {
				if err := stopDev(cmd); err != nil {
					return err
				}
				
				return runDev(cmd, args)
			},
		},
	)

	return dev
}

func runDev(cmd *cobra.Command, _ []string) error {
	if err := runCompose(cmd, "dev", "up", "-d", "--build", "--remove-orphans"); err != nil {
		return err
	}

	if err := helpers.RunProjectCommand(cmd, "dekit", "up"); err != nil {
		return err
	}

	return helpers.RunProjectCommand(cmd, "dekit", "attach")
}

func stopDev(cmd *cobra.Command) error {
	if err := helpers.RunProjectCommand(cmd, "dekit", "down"); err != nil {
		return err
	}
	
	return runCompose(cmd, "dev", "down")
}
