package commands

import (
	"github.com/rafasixteen/cinelis/tools/cli/internal/helpers"
	"github.com/spf13/cobra"
)

func newConsoleCommand() *cobra.Command {
	return &cobra.Command{
		Use:                "console <command> [args...]",
		Short:              "Run a command in the development console container",
		DisableFlagParsing: true,
		Example: helpers.CommandExamples(
			"cinelis console php --version",
			"cinelis console php yii rbac/init",
			"cinelis console php yii rbac/create-admin admin@example.com password Admin",
		),
		RunE: func(cmd *cobra.Command, args []string) error {
			if helpers.WantsHelp(args) {
				return cmd.Help()
			}
			
			return runConsole(cmd, args...)
		},
	}
}

func runConsole(cmd *cobra.Command, args ...string) error {
	composeArgs := append([]string{"dev", "run", "--rm", "--no-deps", "console"}, args...)
	return runCompose(cmd, composeArgs...)
}
