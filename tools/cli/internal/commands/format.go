package commands

import (
	"github.com/rafasixteen/cinelis/tools/cli/internal/helpers"
	"github.com/spf13/cobra"
)

func newFormatCommand() *cobra.Command {
	var check bool
	
	format := &cobra.Command{
		Use:   "format",
		Short: "Format PHP and frontend source files",
		Example: helpers.CommandExamples(
			"cinelis format",
			"cinelis format --check",
		),
		Args: cobra.NoArgs,
		RunE: func(cmd *cobra.Command, _ []string) error {
			phpMode, prettierMode := "fix", "--write"
			if check {
				phpMode, prettierMode = "check", "--check"
			}

			if err := helpers.RunProjectCommand(cmd, "php", "vendor/bin/php-cs-fixer", phpMode, "--config=.php-cs-fixer.dist.php"); err != nil {
				return err
			}

			return helpers.RunProjectCommand(cmd, "mise", "exec", "--", "prettier", prettierMode,
				"--ignore-unknown", "--config=.prettierrc", "--ignore-path=.prettierignore", "**/*.{css,js,mjs,json,yml,yaml}")
		},
	}

	format.Flags().BoolVar(&check, "check", false, "Check formatting without modifying files")
	return format
}
