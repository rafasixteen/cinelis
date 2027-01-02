package main

import (
	"errors"
	"fmt"
	"os"
	"os/exec"
	"strings"

	"github.com/rafasixteen/cinelis/tools/cli/internal/commands"
)

func main() {
	root := commands.NewRootCommand()
	root.SetArgs(expandReversePortFlags(os.Args[1:]))
	if err := root.Execute(); err != nil {
		fmt.Fprintln(os.Stderr, err)

		if exitErr, ok := errors.AsType[*exec.ExitError](err); ok && exitErr.ExitCode() >= 0 {
			os.Exit(exitErr.ExitCode())
		}

		os.Exit(1)
	}
}

func expandReversePortFlags(args []string) []string {
	if len(args) < 2 || args[0] != "android" || args[1] != "reverse" {
		return args
	}

	expanded := append([]string(nil), args...)
	for i := 2; i < len(expanded); i++ {
		if expanded[i] == "--" {
			break
		}
		switch {
		case expanded[i] == "-dp":
			expanded[i] = "--device-port"
		case expanded[i] == "-hp":
			expanded[i] = "--host-port"
		case strings.HasPrefix(expanded[i], "-dp="):
			expanded[i] = "--device-port=" + strings.TrimPrefix(expanded[i], "-dp=")
		case strings.HasPrefix(expanded[i], "-hp="):
			expanded[i] = "--host-port=" + strings.TrimPrefix(expanded[i], "-hp=")
		}
	}
	return expanded
}
