package commands

import (
	"errors"
	"strings"

	"github.com/rafasixteen/cinelis/tools/cli/internal/helpers"
	"github.com/spf13/cobra"
)

func newMigrateCommand() *cobra.Command {
	migrate := &cobra.Command{
		Use:   "migrate",
		Short: "Manage Yii database migrations",
		Example: helpers.CommandExamples(
			"cinelis migrate",
			"cinelis migrate status",
			"cinelis migrate create add_movie_slug",
		),
		Args: cobra.NoArgs,
		RunE: func(cmd *cobra.Command, _ []string) error {
			return runMigration(cmd, "migrate")
		},
	}

	for _, action := range []struct {
		name  string
		short string
		route string
	}{
		{"up", "Apply pending migrations", "migrate"},
		{"status", "Show applied migrations", "migrate/history"},
		{"down", "Revert the latest migration", "migrate/down"},
	} {
		migrate.AddCommand(&cobra.Command{
			Use:   action.name,
			Short: action.short,
			Args:  cobra.NoArgs,
			RunE: func(cmd *cobra.Command, _ []string) error {
				return runMigration(cmd, action.route)
			},
		})
	}

	migrate.AddCommand(&cobra.Command{
		Use:   "create <name>",
		Short: "Create a Yii migration",
		Args:  cobra.ExactArgs(1),
		RunE: func(cmd *cobra.Command, args []string) error {
			if strings.TrimSpace(args[0]) == "" {
				return errors.New("migration name is required")
			}
			return runMigration(cmd, "migrate/create", args[0])
		},
	})

	return migrate
}

func runMigration(cmd *cobra.Command, args ...string) error {
	composeArgs := append([]string{"dev", "run", "--rm", "--no-deps", "console", "php", "yii"}, args...)
	return runCompose(cmd, composeArgs...)
}
