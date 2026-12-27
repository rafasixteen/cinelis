package main

import (
	"errors"
	"fmt"
	"os"
	"os/exec"

	"github.com/rafasixteen/cinelis/tools/cli/internal/commands"
)

func main() {
	if err := commands.NewRootCommand().Execute(); err != nil {
		fmt.Fprintln(os.Stderr, err)

		if exitErr, ok := errors.AsType[*exec.ExitError](err); ok && exitErr.ExitCode() >= 0 {
			os.Exit(exitErr.ExitCode())
		}

		os.Exit(1)
	}
}
