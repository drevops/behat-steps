<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Extension\Call\Attribute\KeepSavedValueTokens;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Steps\Exception\AssertionException;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;

/**
 * Run local shell commands and assert on their result.
 *
 * - Run a shell command and capture its output, error output, and exit code.
 * - Assert that the command succeeded or failed.
 * - Assert the exit code, standard output, and error output.
 * - Assert how long the command took to complete.
 * - Save the standard output for later steps.
 *
 * Commands run through the system shell with the privileges of the process
 * that runs the tests. The command string is passed to the shell verbatim and
 * is subject to shell expansion, so untrusted input must never be
 * interpolated into it. The shell reads the value of a `{{ name }}` token
 * naming a saved value from an environment variable, as 1 word, and doesn't
 * run it as code. A command that evaluates its own arguments, such as
 * `sh -c`, still does. The step fails for a token after a command
 * substitution or shell arithmetic, and for a value that would become an
 * option. In a command that evaluates a variable as arithmetic, a value must
 * be digits.
 *
 * @title Shell commands
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait CommandTrait {

  use SavedValueTrait;
  use StringTrait;

  /**
   * Standard output (stdout) captured from the last command.
   */
  protected string $commandStdout = '';

  /**
   * Error output (stderr) captured from the last command.
   */
  protected string $commandStderr = '';

  /**
   * Exit code of the last command, or NULL when no command has run yet.
   */
  protected ?int $commandExitCode = NULL;

  /**
   * Wall-clock duration of the last command, in seconds.
   */
  protected float $commandDuration = 0.0;

  /**
   * Clear captured command state before each scenario.
   */
  #[BeforeScenario]
  public function commandBeforeScenario(BeforeScenarioScope $scope): void {
    $this->commandResetState();
  }

  /**
   * Clear captured command state after each scenario.
   */
  #[AfterScenario]
  public function commandAfterScenario(AfterScenarioScope $scope): void {
    $this->commandResetState();
  }

  /**
   * Run a shell command.
   *
   * @code
   * When I run the command "php -v"
   * When I run the command "./vendor/bin/phpunit --version"
   * @endcode
   *
   * @actor:person
   */
  #[When('I run the command :command')]
  #[KeepSavedValueTokens]
  public function commandRun(string $command): void {
    $this->commandResetState();

    [$command, $environment] = $this->commandBindSavedValues($command);

    [
      'exit_code' => $this->commandExitCode,
      'duration' => $this->commandDuration,
      'stdout' => $this->commandStdout,
      'stderr' => $this->commandStderr,
    ] = $this->commandExecute($command, $environment);
  }

  /**
   * Save the output of the last command for later steps to use as a token.
   *
   * The output is the command's standard output (stdout), without the line
   * breaks that end it.
   *
   * @code
   * When I run the command "git rev-parse HEAD"
   * And I save the command output as "commit"
   * Then the element ".version" should contain "{{ commit }}"
   * @endcode
   *
   * @actor:person
   */
  #[When('I save the command output as :name')]
  public function commandSaveOutput(string $name): void {
    $this->commandRequireRun();

    $this->savedValueSet($name, rtrim($this->commandStdout, "\r\n"));
  }

  /**
   * Assert that the last command succeeded.
   *
   * @code
   * When I run the command "php -v"
   * Then the command should succeed
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command should succeed')]
  public function commandAssertSuccess(): void {
    $this->commandRequireRun();

    $exit_code = (int) $this->commandExitCode;

    if ($exit_code !== 0) {
      throw new AssertionException(sprintf('Expected the command to succeed, but it exited with code %d. Error output: %s.', $exit_code, $this->commandStderr));
    }
  }

  /**
   * Assert that the last command failed.
   *
   * @code
   * When I run the command "phpcs --standard=NonExisting"
   * Then the command should fail
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command should fail')]
  public function commandAssertFailure(): void {
    $this->commandRequireRun();

    if ((int) $this->commandExitCode === 0) {
      throw new AssertionException('Expected the command to fail, but it exited with code 0.');
    }
  }

  /**
   * Assert that the last command exited with a specific code.
   *
   * @code
   * When I run the command "php -r 'exit(3);'"
   * Then the command exit code should be 3
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command exit code should be :code')]
  public function commandAssertExitCodeEquals(string $code): void {
    $this->commandRequireRun();

    $expected = $this->stringParseInteger($code, 'exit code');
    $exit_code = (int) $this->commandExitCode;

    if ($exit_code !== $expected) {
      throw new AssertionException(sprintf('Expected the command to exit with code %d, but it exited with code %d.', $expected, $exit_code));
    }
  }

  /**
   * Assert that the command output contains a string.
   *
   * The output is the command's standard output (stdout).
   *
   * @code
   * When I run the command "echo hello"
   * Then the command output should contain "hello"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command output should contain :value')]
  public function commandAssertOutputContains(string $value): void {
    $this->commandRequireRun();

    if (!str_contains($this->commandStdout, $value)) {
      throw new AssertionException(sprintf('Expected the command output to contain "%s", but it did not. Actual output: %s.', $value, $this->commandStdout));
    }
  }

  /**
   * Assert that the command output does not contain a string.
   *
   * The output is the command's standard output (stdout).
   *
   * @code
   * When I run the command "echo hello"
   * Then the command output should not contain "goodbye"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command output should not contain :value')]
  public function commandAssertOutputNotContains(string $value): void {
    $this->commandRequireRun();

    if (str_contains($this->commandStdout, $value)) {
      throw new AssertionException(sprintf('Expected the command output to not contain "%s", but it did. Actual output: %s.', $value, $this->commandStdout));
    }
  }

  /**
   * Assert that the command output equals a string.
   *
   * The output is the command's standard output (stdout). Leading and trailing
   * whitespace is ignored on both sides so a trailing newline emitted by the
   * command does not cause a mismatch.
   *
   * @code
   * When I run the command "echo hello"
   * Then the command output should be "hello"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command output should be :value')]
  public function commandAssertOutputEquals(string $value): void {
    $this->commandRequireRun();

    if (trim($this->commandStdout) !== trim($value)) {
      throw new AssertionException(sprintf('Expected the command output to be "%s", but got "%s".', trim($value), trim($this->commandStdout)));
    }
  }

  /**
   * Assert that the command error output contains a string.
   *
   * The error output is the command's standard error (stderr).
   *
   * @code
   * When I run the command "ls /nonexistent"
   * Then the command error output should contain "No such file"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command error output should contain :value')]
  public function commandAssertErrorOutputContains(string $value): void {
    $this->commandRequireRun();

    if (!str_contains($this->commandStderr, $value)) {
      throw new AssertionException(sprintf('Expected the command error output to contain "%s", but it did not. Actual error output: %s.', $value, $this->commandStderr));
    }
  }

  /**
   * Assert that the command completed in less than a number of seconds.
   *
   * @code
   * When I run the command "echo hello"
   * Then the command should complete in less than 5 seconds
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command should complete in less than :seconds second(s)')]
  public function commandAssertDurationLessThan(string $seconds): void {
    $this->commandRequireRun();

    $limit = $this->stringParseNumber($seconds, 'duration', 0);

    if ($this->commandDuration >= $limit) {
      throw new AssertionException(sprintf('Expected the command to complete in less than %s seconds, but it took %.3f seconds.', $seconds, $this->commandDuration));
    }
  }

  /**
   * Assert that the command completed in more than a number of seconds.
   *
   * @code
   * When I run the command "sleep 2"
   * Then the command should complete in more than 1 second
   * @endcode
   *
   * @actor:system
   */
  #[Then('the command should complete in more than :seconds second(s)')]
  public function commandAssertDurationMoreThan(string $seconds): void {
    $this->commandRequireRun();

    $limit = $this->stringParseNumber($seconds, 'duration', 0);

    if ($this->commandDuration <= $limit) {
      throw new AssertionException(sprintf('Expected the command to complete in more than %s seconds, but it took %.3f seconds.', $seconds, $this->commandDuration));
    }
  }

  /**
   * Replace the tokens naming saved values with environment variables.
   *
   * The shell expands a variable without parsing its value as code.
   *
   * @param string $command
   *   The command, with its tokens as written.
   *
   * @return array{0: string, 1: array<string, string>}
   *   The command to run, and the variables it reads keyed by name.
   *
   * @throws \RuntimeException
   *   When a token follows shell syntax that nests or evaluates text, or when a
   *   value could become an option, holds a NUL byte or isn't made of digits in
   *   a command that evaluates a variable.
   */
  protected function commandBindSavedValues(string $command): array {
    $result = '';
    $written = '';
    $pending = '';
    $word = NULL;
    $quote = NULL;
    $environment = [];

    $is_evaluated = $this->commandEvaluatesVariable($command);

    foreach ($this->savedValueGetRegistry()->split($command) as $piece) {
      $value = $piece['value'];

      if ($value === NULL) {
        $result .= $piece['text'];
        $written .= $piece['text'];
        $pending .= $piece['text'];

        continue;
      }

      // Quotes nest inside a substitution or an expansion, a here-document
      // keeps them as text, and arithmetic evaluates a variable. A shell joins
      // lines at an escaped line break, so any of these can span 2 lines.
      if (preg_match('/`|\$\(|\$\[|\(\(|<</', str_replace("\\\n", '', $written)) === 1 || $this->commandHasOpenExpansion($written)) {
        throw new \RuntimeException(sprintf('The token "%s" comes after a command substitution, shell arithmetic or a here-document, or inside "${ }", where the shell could split or evaluate the saved value. Move the token before it, or run the commands in separate steps.', $piece['text']));
      }

      $written .= $piece['text'];
      $rest = substr($command, strlen($written));

      if ($this->commandHasEvaluatedToken($written, $rest)) {
        throw new \RuntimeException(sprintf('The shell would evaluate the saved value of the token "%s" as arithmetic. Use "[ ]" to compare numbers, and keep the token out of an array subscript, an integer variable and a variable name.', $piece['text']));
      }

      if ($is_evaluated && preg_match('/\A\d*\z/', $value) !== 1) {
        throw new \RuntimeException(sprintf('The command evaluates a variable as arithmetic or as a variable name, which can run a value as code, so the token "%s" can only stand for digits. Do the evaluation in a separate step.', $piece['text']));
      }

      [$word, $quote, $is_dollar] = $this->savedValueParseWord($pending, $word, $quote, TRUE);
      $pending = '';

      // Escape a '$' that Bash would drop before the quoted variable.
      if ($is_dollar) {
        $result = (string) preg_replace('/\$((?:\\\\\n)*)\z/', '\\\\$$1', $result);
        $word = substr((string) $word, 0, -1) . '.';
      }

      if ($quote !== '#') {
        if ($this->commandIsOptionPart($written, $word ?? '', $value)) {
          throw new \RuntimeException(sprintf('The command could read the saved value "%s" as an option, because the value or the text right before it starts with "-".', $value));
        }

        $this->commandRequireInertAssignment($command, $word ?? '', $value);

        // The value isn't shell syntax, so only mark that the word has text.
        $word .= $value === '' ? '' : '.';
      }

      if (str_contains($value, "\0")) {
        throw new \RuntimeException(sprintf('The value of the token "%s" holds a NUL byte, which a command cannot receive.', $piece['text']));
      }

      $name = 'BEHAT_STEPS_SAVED_VALUE_' . (count($environment) + 1);
      $environment[$name] = $value;

      // Closing the open quote first keeps a '$' before the token as text.
      $result .= match ($quote) {
        '"' => '""${' . $name . '}""',
        "'" => '\'"${' . $name . '}"\'',
        default => '"${' . $name . '}"',
      };
    }

    return [$result, $environment];
  }

  /**
   * Whether a shell evaluates the value of a token as arithmetic.
   *
   * A numeric operator of '[[ ]]' and an array subscript evaluate the value
   * they receive, as arithmetic does. A quoted '[[' is text, but 'declare' and
   * 'unset' evaluate a subscript in a quoted argument.
   *
   * @param string $written
   *   The command up to and including the token.
   * @param string $rest
   *   The command after the token.
   */
  protected function commandHasEvaluatedToken(string $written, string $rest): bool {
    if (preg_match('/\[\[(?:(?!\]\]).)*\z/s', $this->commandRemoveQuoted($written), $matches) === 1 && preg_match('/\s-(?:eq|ne|lt|le|gt|ge|v)\s/', $matches[0] . explode(']]', $rest)[0]) === 1) {
      return TRUE;
    }

    if (preg_match('/(?:\w|=\((?:[^)]*\s)?)\[[^\]]*\z/', $this->commandMaskTokens($written)) === 1 && preg_match('/^[^\]]*\]\+?=/', $this->commandMaskTokens($rest)) === 1) {
      return TRUE;
    }

    return $this->commandHasArithmeticOperand($written);
  }

  /**
   * Whether a command could read a saved value as a part of an option.
   *
   * The value can start an option or continue its name up to the '='.
   *
   * @param string $written
   *   The command up to and including the token.
   * @param string $word
   *   The word before the token.
   * @param string $value
   *   The saved value.
   */
  protected function commandIsOptionPart(string $written, string $word, string $value): bool {
    if ($value === '') {
      return FALSE;
    }

    if (preg_match('/^-[^=]*\z/', $word) === 1) {
      return TRUE;
    }

    // A variable before the dashes can be empty or end in a space. A brace
    // expansion makes a word of each item in it.
    $brace = $this->commandHasOpenBrace($written) ? '|[{,]' : '';

    return preg_match('/(^|\$((?<nested>\{(?:[^{}]++|(?&nested))*\})|\w+|[^\w{])' . $brace . ')-+.?\z/s', $word . $value[0]) === 1;
  }

  /**
   * Require a saved value to stay 1 word in the variable it is assigned to.
   *
   * @param string $command
   *   The whole command.
   * @param string $word
   *   The word before the token, such as 'url='. A word that assigns no
   *   variable is not checked.
   * @param string $value
   *   The saved value.
   *
   * @throws \RuntimeException
   *   When the command expands the variable where the value would become an
   *   option or several words.
   */
  protected function commandRequireInertAssignment(string $command, string $word, string $value): void {
    if (preg_match('/^([a-z_]\w*)\+?=/i', $word, $matches) !== 1) {
      return;
    }

    $active = $this->commandRemoveLiterals($command);
    $variable = '\$(?:\{' . $matches[1] . '\b|' . $matches[1] . '\b)';

    if ($word === $matches[0] && str_starts_with($value, '-') && preg_match('/(?:^|[\s;|&(])["\']?' . $variable . '/', $active) === 1) {
      throw new \RuntimeException(sprintf('The command could read the saved value "%s" as an option, because the variable "%s" holds it and the value starts with "-".', $value, $matches[1]));
    }

    if (preg_match('/\s/', $value) !== 1) {
      return;
    }

    // Neither '[[ ]]', 'case' nor an assignment splits an unquoted variable.
    $unquoted = (string) preg_replace('/\[\[.*?\]\]|\bcase\s+\S+\s+in\b/s', '', $this->commandRemoveQuoted($command));

    if (preg_match('/(?<!=)' . $variable . '|-[\w-]*=' . $variable . '/', $unquoted) === 1 || preg_match('/\$\([^)"\']*\s' . $variable . '/', $active) === 1) {
      throw new \RuntimeException(sprintf('The shell would split the saved value "%s", because the command uses the variable "%s" without quotes. Write "$%2$s" in double quotes.', $value, $matches[1]));
    }
  }

  /**
   * Whether a command ends inside a '${ }' expansion.
   *
   * A quote in an expansion can hold a brace that does not end it, so an
   * expansion with a quote counts as open.
   *
   * @param string $command
   *   The command up to a token.
   */
  protected function commandHasOpenExpansion(string $command): bool {
    $command = (string) preg_replace(['/\\\\\n/', '/\{\{[^{}\r\n]+\}\}/'], '', $command);

    do {
      $command = (string) preg_replace('/\$\{[^{}\'"\\\\]*\}/', '', $command, -1, $count);
    } while ($count > 0);

    return str_contains($command, '${');
  }

  /**
   * Whether a command evaluates the text of a variable.
   *
   * Bash runs a command substitution inside a variable that it reads as
   * arithmetic, or as the name of another variable.
   *
   * @param string $command
   *   The whole command.
   */
  protected function commandEvaluatesVariable(string $command): bool {
    $active = $this->commandRemoveLiterals($command);

    if (preg_match('/\(\(|\$\[|\$\{(?:!|#?(?:\w+|[@*])(?:\[|:[^-=+?]|@P))/', $active) === 1) {
      return TRUE;
    }

    $start = $this->commandGetStartPattern();
    $unquoted = $this->commandRemoveQuoted($command);

    $patterns = [
      '/\[\[.*\s\-(?:eq|ne|lt|le|gt|ge|v)\s/s',
      '/' . $start . '(?:declare|typeset|local)\s(?:[^;|&\n]*\s)?-\w*[in]/',
      '/' . $start . 'let\s/',
      '/' . $start . '\w+\[(?!\d+\])[^\]]*\]\+?=/',
      '/\w=\((?:[^)]*\s)?\[(?!\d+\])[^\]]*\]\+?=/',
    ];

    foreach ($patterns as $pattern) {
      if (preg_match($pattern, $unquoted) === 1) {
        return TRUE;
      }
    }

    // These builtins take a variable name, which a variable can hold, or which
    // has a subscript. The unquoted text shows that the builtin runs, and the
    // active text shows the name inside double quotes.
    $builtins = [
      '(?:unset|read|mapfile|readarray)\s' => '\b(?:unset|read|mapfile|readarray)\s[^;|&\n]*[$\[]',
      '(?:declare|typeset|local)\s' => '\b(?:declare|typeset|local)\s+(?:(?:[^\s;|&"]|"[^"]*")+\s+)*"?(?:\$|\w+\[)',
      '(?:\[|test)\s(?:[^;|&\n]*\s)?-v' => '(?:\[|\btest)\s(?:[^;|&\n]*\s)?-v\s*["\']?(?:\$|\w+\[)',
      'printf\s+-v' => '\bprintf\s+-v\s*["\']?(?:\$|\w+\[)',
    ];

    foreach ($builtins as $builtin => $operand) {
      if (preg_match('/' . $start . $builtin . '/', $unquoted) === 1 && preg_match('/' . $operand . '/', $active) === 1) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Replace each token in a command with an underscore.
   *
   * The name of a saved value can hold a quote or a hash, which are no shell
   * syntax there.
   *
   * @param string $command
   *   The command, or a part of it.
   */
  protected function commandMaskTokens(string $command): string {
    $pieces = $this->savedValueGetRegistry()->split($command);

    return implode('', array_map(static fn(array $piece): string => $piece['value'] === NULL ? $piece['text'] : '_', $pieces));
  }

  /**
   * Remove the text that a shell never expands from a command.
   *
   * @param string $command
   *   The whole command.
   *
   * @return string
   *   The command without single-quoted text, comments and escaped characters.
   *   Only its escaped line breaks are removed when quotes nest in it, because
   *   the end of a quote is uncertain then.
   */
  protected function commandRemoveLiterals(string $command): string {
    $command = $this->commandMaskTokens($command);
    $active = preg_replace_callback('/(?<![^\s;|&()])#[^\n]*|\'[^\']*(?:\'|\z)|"(?:\\\\.|[^"\\\\]++)*+(?:"|\z)|\\\\[^\n]#?|\\\\\n(?:(?<=[^\s;|&()]\\\\\n)#)?/s', static fn(array $matches): string => $matches[0][0] === '"' ? (string) preg_replace('/\\\\./s', '', $matches[0]) : '', $command) ?? throw new \RuntimeException(sprintf('The quotes in the command cannot be checked: %s.', preg_last_error_msg()));

    if (preg_match('/`|\$\((?!\()|<<|\$\{(?![^{}\'"\\\\`]*\})/', $active) === 1) {
      return str_replace("\\\n", '', $command);
    }

    return $active;
  }

  /**
   * Get the pattern of the text before the name of a command.
   */
  protected function commandGetStartPattern(): string {
    return '(?:^|[;|&()\n]|\{\s)\s*(?:(?:if|then|else|elif|while|until|do|time|builtin|command|!|\w+=\S*)\s+)*';
  }

  /**
   * Whether a command ends in an operand that a builtin evaluates.
   *
   * 'let' and an integer variable evaluate a value as arithmetic. A builtin
   * that takes a variable name evaluates a subscript in that name.
   *
   * @param string $command
   *   The command up to and including a token.
   */
  protected function commandHasArithmeticOperand(string $command): bool {
    $unquoted = $this->commandRemoveQuoted($command);
    $start = $this->commandGetStartPattern();
    $integer = '(?:declare|typeset|local)\s(?:[^;|&\n]*\s)?-\w*[in]\w*\s';

    $patterns = [
      '/' . $start . '(?:let|unset|read|mapfile|readarray)\s[^;|&\n]*\z/',
      '/' . $start . $integer . '[^;|&\n]*\z/',
      '/' . $start . $integer . '.*(?<![^\s;|&(])\w+\+?=[^\s;|&]*\z/s',
      '/' . $start . '(?:\[|test)\s(?:[^;|&\n]*\s)?-v\s+_?\z/',
    ];

    foreach ($patterns as $pattern) {
      if (preg_match($pattern, $unquoted) === 1) {
        return TRUE;
      }
    }

    // The name a builtin takes can be quoted, with the token in its subscript.
    $name = '\s*["\']?(?:\w+\[[^\]]*)?\{\{[^{}\r\n]+\}\}\z';

    if (preg_match('/\bprintf\s+-v' . $name . '/', $command) === 1) {
      return TRUE;
    }

    if (preg_match('/' . $start . '(?:\[|test)\s(?:[^;|&\n]*\s)?-v\b/', $unquoted) === 1 && preg_match('/\s-v' . $name . '/', $command) === 1) {
      return TRUE;
    }

    return preg_match('/' . $start . '(?:declare|typeset|local)\s[^;|&\n]*\z/', $unquoted) === 1 && preg_match('/\s' . $name . '/', $command) === 1;
  }

  /**
   * Whether a command ends inside a brace of a shell word.
   *
   * @param string $command
   *   The command up to and including a token. A brace inside quotes, or in a
   *   token, does not count.
   */
  protected function commandHasOpenBrace(string $command): bool {
    return preg_match('/\{[^\s;|&()<>]*\z/', $this->commandRemoveQuoted($command)) === 1;
  }

  /**
   * Remove the quoted text, escaped characters and comments from a command.
   *
   * @param string $command
   *   The command up to and including a token. A quote can still be open.
   *
   * @return string
   *   The command, with an underscore in place of each token.
   */
  protected function commandRemoveQuoted(string $command): string {
    $command = $this->commandMaskTokens($command);

    return preg_replace('/(?<![^\s;|&()])#[^\n]*|\'[^\']*(?:\'|\z)|"(?:\\\\.|[^"\\\\]++)*+(?:"|\z)|\\\\[^\n]#?|\\\\\n(?:(?<=[^\s;|&()]\\\\\n)#)?/s', '', $command) ?? throw new \RuntimeException(sprintf('The quotes in the command cannot be checked: %s.', preg_last_error_msg()));
  }

  /**
   * Run a shell command and capture its result.
   *
   * Both output pipes are drained as the command runs, and a command running
   * longer than commandGetTimeout() is terminated.
   *
   * @param string $command
   *   The command, passed to the system shell verbatim.
   * @param array<string, string> $environment
   *   Environment variables set for the command, on top of the inherited ones.
   *
   * @return array{exit_code: int, duration: float, stdout: string, stderr: string}
   *   The exit code, the duration in seconds, the standard output and the
   *   error output.
   *
   * @throws \RuntimeException
   *   When the command cannot start, or runs longer than the timeout.
   */
  public function commandExecute(string $command, array $environment = []): array {
    $descriptors = [
      0 => ['pipe', 'r'],
      1 => ['pipe', 'w'],
      2 => ['pipe', 'w'],
    ];

    $started = microtime(TRUE);

    // The environment argument of proc_open() drops every empty variable, so
    // set the variables here for the command to inherit.
    $original = [];

    foreach ($environment as $name => $value) {
      $original[$name] = getenv($name);
      putenv($name . '=' . $value);
    }

    try {
      $process = proc_open($command, $descriptors, $pipes);
    }
    finally {
      foreach ($original as $name => $value) {
        putenv($value === FALSE ? $name : $name . '=' . $value);
      }
    }

    if (!is_resource($process)) {
      // @codeCoverageIgnoreStart
      throw new \RuntimeException(sprintf('Unable to start the command "%s".', $command));
      // @codeCoverageIgnoreEnd
    }

    fclose($pipes[0]);

    // Drain both pipes concurrently. A sequential read deadlocks once a
    // command fills the unread pipe's buffer (~64KB) and blocks before it
    // finishes writing the pipe being read.
    stream_set_blocking($pipes[1], FALSE);
    stream_set_blocking($pipes[2], FALSE);

    $stdout = '';
    $stderr = '';
    $timeout = $this->commandGetTimeout();

    while (!feof($pipes[1]) || !feof($pipes[2])) {
      if (microtime(TRUE) - $started > $timeout) {
        proc_terminate($process, 9);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        throw new \RuntimeException(sprintf('The command "%s" timed out after %d seconds.', $command, $timeout));
      }

      $read = [];

      if (!feof($pipes[1])) {
        $read[] = $pipes[1];
      }

      if (!feof($pipes[2])) {
        $read[] = $pipes[2];
      }

      $write = NULL;
      $except = NULL;

      if (stream_select($read, $write, $except, 1) === FALSE) {
        // @codeCoverageIgnoreStart
        break;
        // @codeCoverageIgnoreEnd
      }

      foreach ($read as $stream) {
        $chunk = fread($stream, 8192);

        if ($chunk === FALSE) {
          // @codeCoverageIgnoreStart
          continue;
          // @codeCoverageIgnoreEnd
        }

        if ($stream === $pipes[1]) {
          $stdout .= $chunk;
        }
        else {
          $stderr .= $chunk;
        }
      }
    }

    fclose($pipes[1]);
    fclose($pipes[2]);

    $exit_code = proc_close($process);

    return [
      'exit_code' => $exit_code,
      'duration' => microtime(TRUE) - $started,
      'stdout' => $stdout,
      'stderr' => $stderr,
    ];
  }

  /**
   * Reset the captured command state.
   */
  protected function commandResetState(): void {
    $this->commandStdout = '';
    $this->commandStderr = '';
    $this->commandExitCode = NULL;
    $this->commandDuration = 0.0;
  }

  /**
   * Require a command to have run in the current scenario.
   *
   * @throws \RuntimeException
   *   When no command has been run yet.
   */
  protected function commandRequireRun(): void {
    if ($this->commandExitCode === NULL) {
      throw new \RuntimeException('No command has been run. Run a command before asserting on its result.');
    }
  }

  /**
   * The maximum time, in seconds, a command may run before it is terminated.
   */
  public function commandGetTimeout(): int {
    return $this->getOptionInt('command', 'timeout');
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function commandConfigSchema(): array {
    return [
      new Option('timeout', default: 300, description: 'The longest time, in seconds, a command can run before the step stops it and fails. A value of 0 or less stops every command at once.'),
    ];
  }

}
