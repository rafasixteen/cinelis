package helpers

import (
	"fmt"
	"io"
	"os"
	"strings"

	"github.com/spf13/cobra"
)

var (
	// helpColorSection marks section and group headings in bold cyan.
	helpColorSection = "1;36"

	// helpColorCommand marks command paths in bold green.
	helpColorCommand = "1;32"

	// helpColorUsage marks example invocations and usage lines in green.
	helpColorUsage = "32"

	// helpColorFlag marks flag names in yellow.
	helpColorFlag = "33"
)

// ConfigureHelp installs the grouped root help and styled help for subcommands.
func ConfigureHelp(root *cobra.Command) {
	root.SetHelpFunc(func(cmd *cobra.Command, args []string) {
		if cmd != root {
			printCommandHelp(cmd.OutOrStdout(), cmd, outputSupportsColor(cmd.OutOrStdout()))
			return
		}

		printRootHelp(cmd.OutOrStdout(), root)
	})
}

// WantsHelp reports whether a passthrough command should show its own help.
func WantsHelp(args []string) bool {
	return len(args) == 0 || (len(args) == 1 && (args[0] == "--help" || args[0] == "-h"))
}

// CommandExamples formats command examples for Cobra's help output.
func CommandExamples(commands ...string) string {
	lines := make([]string, len(commands))
	for index, command := range commands {
		lines[index] = "  " + command
	}

	return strings.Join(lines, "\n")
}

// printCommandHelp writes a command description, styled usage, and its examples.
func printCommandHelp(output io.Writer, command *cobra.Command, color bool) {
	description := command.Long
	if strings.TrimSpace(description) == "" {
		description = command.Short
	}

	if description != "" {
		fmt.Fprintln(output, strings.TrimSpace(description))
		fmt.Fprintln(output)
	}

	if command.Runnable() || command.HasSubCommands() {
		printStyledUsage(output, command.UsageString(), color)
	}
}

// printStyledUsage colors usage sections while preserving Cobra's formatting.
func printStyledUsage(output io.Writer, usage string, color bool) {
	section := ""
	for line := range strings.SplitSeq(strings.TrimRight(usage, "\n"), "\n") {
		trimmed := strings.TrimSpace(line)

		switch trimmed {
		case "Usage:", "Examples:", "Available Commands:", "Flags:", "Global Flags:", "Inherited Flags:":
			section = trimmed
			fmt.Fprintln(output, colorize(line, helpColorSection, color))
			continue
		}

		if trimmed == "" {
			section = ""
			fmt.Fprintln(output)
			continue
		}

		switch section {
		case "Usage:", "Examples:":
			fmt.Fprintln(output, colorize(line, helpColorUsage, color))
		case "Available Commands:":
			fmt.Fprintln(output, colorizeColumn(line, helpColorUsage, color))
		case "Flags:", "Global Flags:", "Inherited Flags:":
			fmt.Fprintln(output, colorizeColumn(line, helpColorFlag, color))
		default:
			fmt.Fprintln(output, line)
		}
	}
}

// colorizeColumn colors the first non-indented column in a help table row.
func colorizeColumn(line string, style string, color bool) string {
	start := strings.IndexFunc(line, func(r rune) bool {
		return r != ' ' && r != '\t'
	})
	if start < 0 {
		return line
	}

	end := strings.IndexAny(line[start:], " \t")
	if end < 0 {
		return colorize(line, style, color)
	}

	end += start
	return line[:start] + colorize(line[start:end], style, color) + line[end:]
}

// printRootHelp prints top-level commands grouped with their complete subcommand trees.
func printRootHelp(output io.Writer, root *cobra.Command) {
	color := outputSupportsColor(output)
	fmt.Fprintf(output, "%s\n\nUsage: %s\n", root.Short, root.CommandPath())

	for _, group := range root.Groups() {
		commands := commandsInGroup(root, group.ID)
		if len(commands) == 0 {
			continue
		}

		fmt.Fprintf(output, "\n%s\n", colorize(group.Title, helpColorSection, color))
		for _, command := range commands {
			printCommandTree(output, command, 0, color)
		}
	}

	fmt.Fprintf(output, "\nUse \"%s <command> --help\" for command details.\n", root.CommandPath())
}

// commandsInGroup returns visible direct children assigned to the requested group.
func commandsInGroup(parent *cobra.Command, groupID string) []*cobra.Command {
	var commands []*cobra.Command
	for _, command := range parent.Commands() {
		if command.Hidden || command.Name() == "help" || command.GroupID != groupID {
			continue
		}

		commands = append(commands, command)
	}

	return commands
}

// printCommandTree prints a command and recursively prints its visible children.
func printCommandTree(output io.Writer, command *cobra.Command, depth int, color bool) {
	indent := strings.Repeat("  ", depth+1)
	usage := command.CommandPath()

	if positional := strings.TrimSpace(strings.TrimPrefix(command.Use, command.Name())); positional != "" {
		usage += " " + positional
	}

	fmt.Fprintf(output, "%s%s %s\n", indent, colorize(fmt.Sprintf("%-44s", usage), helpColorCommand, color), command.Short)

	for _, child := range command.Commands() {
		if child.Hidden || child.Name() == "help" {
			continue
		}

		printCommandTree(output, child, depth+1, color)
	}
}

// outputSupportsColor enables ANSI colors only for terminal output that allows them.
func outputSupportsColor(output io.Writer) bool {
	if os.Getenv("NO_COLOR") != "" || os.Getenv("TERM") == "dumb" {
		return false
	}

	file, ok := output.(*os.File)
	if !ok {
		return false
	}

	info, err := file.Stat()
	return err == nil && info.Mode()&os.ModeCharDevice != 0
}

// colorize wraps text in an ANSI style when terminal colors are enabled.
func colorize(text string, style string, enabled bool) string {
	if !enabled {
		return text
	}

	return "\033[" + style + "m" + text + "\033[0m"
}
