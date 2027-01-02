package commands

import (
	"github.com/rafasixteen/cinelis/tools/cli/internal/helpers"
	"github.com/spf13/cobra"
)

// NewRootCommand assembles the CLI command tree and its top-level groups.
func NewRootCommand() *cobra.Command {
	root := &cobra.Command{
		Use:           "cinelis",
		Short:         "Development and project commands for CineLis",
		SilenceUsage:  true,
		SilenceErrors: true,
	}

	root.AddGroup(
		&cobra.Group{ID: "development", Title: "Development"},
		&cobra.Group{ID: "infrastructure", Title: "Infrastructure"},
		&cobra.Group{ID: "database", Title: "Database"},
		&cobra.Group{ID: "other", Title: "Other"},
	)

	dev := newDevCommand()
	dev.GroupID = "development"

	android := newAndroidCommand()
	android.GroupID = "development"

	format := newFormatCommand()
	format.GroupID = "development"

	docker := newDockerCommand()
	docker.GroupID = "infrastructure"

	console := newConsoleCommand()
	console.GroupID = "infrastructure"

	migrate := newMigrateCommand()
	migrate.GroupID = "database"

	root.AddCommand(dev, android, format, docker, console, migrate)

	root.SetCompletionCommandGroupID("other")
	root.SetHelpCommandGroupID("other")

	root.InitDefaultCompletionCmd()
	helpers.ConfigureHelp(root)

	return root
}
