package commands

import (
	"os"
	"path/filepath"
	"regexp"

	"github.com/rafasixteen/cinelis/tools/cli/internal/helpers"
	"github.com/spf13/cobra"
)

var composeTargetName = regexp.MustCompile(`^[a-z0-9_][a-z0-9_-]*$`)

// newDockerCommand forwards Compose arguments with the selected configuration.
func newDockerCommand() *cobra.Command {
	return &cobra.Command{
		Use:                "docker [target] [compose args...]",
		Short:              "Run Docker Compose for a CineLis target",
		Long:               "Run Docker Compose with infra/<target>/compose.yml. The target defaults to dev.\n",
		DisableFlagParsing: true,
		Example: helpers.CommandExamples(
			"cinelis docker ps",
			"cinelis docker dev up -d",
			"cinelis docker prod logs -f api",
			"cinelis docker staging config",
		),
		RunE: func(cmd *cobra.Command, args []string) error {
			if len(args) == 0 || (len(args) == 1 && (args[0] == "--help" || args[0] == "-h")) {
				return cmd.Help()
			}

			return runCompose(cmd, args...)
		},
	}
}

// runCompose invokes Docker Compose from the project root.
func runCompose(cmd *cobra.Command, args ...string) error {
	process, err := helpers.ProjectProcess(cmd, "docker")
	if err != nil {
		return err
	}

	target, composeArgs := selectComposeTarget(process.Dir, args)
	process.Args = append(process.Args, "compose", "-f", filepath.Join("infra", target, "compose.yml"))
	process.Args = append(process.Args, composeArgs...)

	return process.Run()
}

func selectComposeTarget(root string, args []string) (string, []string) {
	if len(args) == 0 {
		return "dev", args
	}

	switch candidate := args[0]; candidate {
	case "dev", "prod", "staging":
		return candidate, args[1:]
	default:
		if composeTargetName.MatchString(candidate) {
			info, err := os.Stat(filepath.Join(root, "infra", candidate, "compose.yml"))
			if err == nil && info.Mode().IsRegular() {
				return candidate, args[1:]
			}
		}
		
		return "dev", args
	}
}
