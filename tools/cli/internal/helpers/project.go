package helpers

import (
	"errors"
	"os"
	"os/exec"
	"path/filepath"

	"github.com/spf13/cobra"
)

const composeFile = "infra/dev/compose.yml"

// findProjectRoot finds the development Compose file from any project subdirectory.
func findProjectRoot() (string, error) {
	directory, err := os.Getwd()
	if err != nil {
		return "", err
	}

	for {
		info, err := os.Stat(filepath.Join(directory, composeFile))
		if err == nil && info.Mode().IsRegular() {
			return directory, nil
		}
		if err != nil && !errors.Is(err, os.ErrNotExist) {
			return "", err
		}

		parent := filepath.Dir(directory)
		if parent == directory {
			return "", errors.New("not inside the CineLis project (could not find " + composeFile + ")")
		}
		directory = parent
	}
}

// ProjectProcess prepares a process in the repository root with the CLI streams.
func ProjectProcess(cmd *cobra.Command, name string, args ...string) (*exec.Cmd, error) {
	root, err := findProjectRoot()
	if err != nil {
		return nil, err
	}

	process := exec.CommandContext(cmd.Context(), name, args...)
	process.Dir = root
	process.Stdin = cmd.InOrStdin()
	process.Stdout = cmd.OutOrStdout()
	process.Stderr = cmd.ErrOrStderr()

	return process, nil
}

// RunProjectCommand runs a process in the repository root.
func RunProjectCommand(cmd *cobra.Command, name string, args ...string) error {
	process, err := ProjectProcess(cmd, name, args...)
	if err != nil {
		return err
	}

	return process.Run()
}
