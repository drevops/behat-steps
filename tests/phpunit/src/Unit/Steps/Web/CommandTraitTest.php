<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use DrevOps\BehatSteps\Steps\Exception\AssertionException;
use DrevOps\BehatSteps\Steps\Web\CommandTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for CommandTrait.
 */
#[CoversTrait(CommandTrait::class)]
class CommandTraitTest extends UnitTestCase {

  /**
   * A test implementation of CommandTrait.
   *
   * @var \DrevOps\BehatSteps\Tests\Unit\Steps\Web\CommandTraitTestImplementation
   */
  protected $testObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testObject = new CommandTraitTestImplementation();
  }

  public function testRunCapturesOutputExitCodeAndDuration(): void {
    $this->testObject->commandRun('echo hello');

    $this->assertSame(0, $this->testObject->testGetExitCode());
    $this->assertStringContainsString('hello', $this->testObject->testGetStdout());
    $this->assertSame('', $this->testObject->testGetStderr());
    $this->assertGreaterThan(0.0, $this->testObject->testGetDuration());

    $this->testObject->commandAssertSuccess();
    $this->testObject->commandAssertExitCodeEquals('0');
    $this->testObject->commandAssertOutputContains('hello');
    $this->testObject->commandAssertOutputEquals('hello');
    $this->testObject->commandAssertOutputNotContains('goodbye');
    $this->testObject->commandAssertDurationLessThan('60');
    $this->testObject->commandAssertDurationMoreThan('0');
  }

  public function testSaveOutputDropsOnlyTheTrailingLineBreaks(): void {
    $this->testObject->commandRun("printf ' a\\nb \\n\\n'");
    $this->testObject->commandSaveOutput('output');

    $this->assertSame(" a\nb ", $this->testObject->savedValueSubstitute('{{ output }}'));
  }

  /**
   * Tests that the shell receives a saved value as data.
   *
   * @param string $command
   *   The command, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string $expected
   *   The standard output.
   */
  #[DataProvider('dataProviderSavedValueIsNotRunAsCode')]
  public function testSavedValueIsNotRunAsCode(string $command, string $value, string $expected): void {
    $this->testObject->savedValueSet('value', $value);

    $this->testObject->commandRun($command);

    $this->assertSame($expected, $this->testObject->testGetStdout());
    $this->testObject->commandAssertSuccess();
  }

  public static function dataProviderSavedValueIsNotRunAsCode(): \Iterator {
    $values = [
      'separator' => '1; echo injected',
      'substitution' => '$(echo injected) `echo injected`',
      'single quote' => "'; echo injected; '",
      'double quote' => '"; echo injected; "',
      'several words' => 'a  b * $HOME',
      'line break' => "a\necho injected",
      'empty' => '',
    ];

    foreach ($values as $name => $value) {
      yield $name . ', unquoted' => ["printf '<%s>' {{ value }}", $value, '<' . $value . '>'];
      yield $name . ', in double quotes' => ['printf \'<%s>\' "a {{ value }} b"', $value, '<a ' . $value . ' b>'];
      yield $name . ', in single quotes' => ["printf '<%s>' 'a {{ value }} b'", $value, '<a ' . $value . ' b>'];
      yield $name . ', after an escaped quote' => ["printf '<%s>' \\'{{ value }}", $value, "<'" . $value . '>'];
    }

    yield 'builtin name as an argument' => ["printf '%s-%s' let {{ value }}", 'abc', 'let-abc'];
    yield 'variable that is no integer' => ['if false; then declare x={{ value }}; fi; printf done', 'abc', 'done'];
    yield 'value printed to a variable' => ['if false; then printf -v out %s {{ value }}; fi; printf done', 'abc', 'done'];
    yield 'text comparison after the token' => ["n={{ value }}; test \"\$n\" = abc && printf '%s' \"\${n:-none}\"", 'abc', 'abc'];
    yield 'builtin and its option as arguments' => ["printf '%s' declare -i {{ value }}", 'abc', 'declare-iabc'];
    yield 'builtins with a variable as arguments' => ["n={{ value }}; printf '%s' unset \"\$n\" test -v \"\$n\"", 'abc', 'unsetabctest-vabc'];
    yield 'expansion in single quotes' => ["printf '%s' {{ value }} '\${!n}'", 'abc', 'abc${!n}'];
    yield 'escaped expansion in double quotes' => ["printf '%s' {{ value }} \"\\\${!n}\"", 'abc', 'abc${!n}'];
    yield 'arithmetic in a comment' => ["printf '%s' {{ value }} # \$((n + 1))", 'abc', 'abc'];
    yield 'several words in a quoted variable' => ["n={{ value }}; printf '<%s>' \"\$n\"", 'a b', '<a b>'];
    yield 'several words in a comparison' => ["n={{ value }}; test \"\$n\" = 'a b' && printf yes", 'a b', 'yes'];
    yield 'dash in a variable inside a word' => ["n={{ value }}; printf '<%s>' \"a\$n\"", '-x', '<a-x>'];
    yield 'volume option with a variable' => ["n={{ value }}; printf '%s' run -v \"\$n\"", 'abc', 'run-vabc'];
    yield 'comparison as quoted text' => ["printf '%s' '[[ x -eq {{ value }} ]]'", 'abc', '[[ x -eq abc ]]'];
  }

  /**
   * Tests that a command that can't take a saved value safely doesn't run.
   *
   * @param string $command
   *   The command, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string $message
   *   The start of the failure message.
   */
  #[DataProvider('dataProviderSavedValueIsRejected')]
  public function testSavedValueIsRejected(string $command, string $value, string $message): void {
    $this->testObject->savedValueSet('value', $value);
    $this->testObject->savedValueSet('empty', '');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($message);

    $this->testObject->commandRun($command);
  }

  public static function dataProviderSavedValueIsRejected(): \Iterator {
    $nested = 'The token "{{ value }}" comes after a command substitution, shell arithmetic or a here-document';
    yield 'substitution in double quotes' => ['echo "$(printf %s {{ value }})"', 'a b', $nested];
    yield 'quoted inside a substitution' => ['echo "$(printf %s "{{ value }}")"', 'a b', $nested];
    yield 'backticks' => ['echo `printf %s {{ value }}`', 'a b', $nested];
    yield 'arithmetic expansion' => ['echo $(( {{ value }} + 1 ))', 'a[$(echo injected >&2)]', $nested];
    yield 'bracket arithmetic' => ['echo $[ {{ value }} + 1 ]', 'a[$(echo injected >&2)]', $nested];
    yield 'arithmetic command' => ['(( {{ value }} ))', 'a[$(echo injected >&2)]', $nested];
    yield 'digits in an arithmetic expansion' => ['echo $(( {{ value }} + 1 ))', '5', $nested];

    $evaluated = 'The command evaluates a variable as arithmetic or as a variable name, which can run a value as code, so the token "{{ value }}" can only stand for digits.';
    yield 'arithmetic after the token' => ['n={{ value }}; echo $((n + 1))', 'a[$(echo injected >&2)]', $evaluated];
    yield 'arithmetic after the token, in double quotes' => ['n={{ value }}; echo "$((n + 1))"', 'a[$(echo injected >&2)]', $evaluated];
    yield 'arithmetic after the token, split by an escaped line break' => ["n={{ value }}; echo \$(\\\n(n + 1))", 'a[$(echo injected >&2)]', $evaluated];
    yield 'bracket arithmetic after the token' => ['n={{ value }}; echo $[n + 1]', 'a[$(echo injected >&2)]', $evaluated];
    yield 'numeric comparison after the token' => ['n={{ value }}; [[ $n -eq 1 ]]', 'a[$(echo injected >&2)]', $evaluated];
    yield 'let after the token' => ['n={{ value }}; let x=n', 'a[$(echo injected >&2)]', $evaluated];
    yield 'integer variable after the token' => ['n={{ value }}; declare -i x=n', 'a[$(echo injected >&2)]', $evaluated];
    yield 'value after an integer variable' => ['if false; then declare -i n=1; fi; printf %s {{ value }}', 'abc', $evaluated];
    yield 'array index' => ['n={{ value }}; echo ${list[n]}', 'a[$(echo injected >&2)]', $evaluated];
    yield 'array index to assign to' => ['n={{ value }}; list[n]=1', 'a[$(echo injected >&2)]', $evaluated];
    yield 'substring' => ['n={{ value }}; echo ${text:n}', 'a[$(echo injected >&2)]', $evaluated];
    yield 'indirect variable' => ['n={{ value }}; echo ${!n}', 'a[$(echo injected >&2)]', $evaluated];
    yield 'variable holding a name to unset' => ['n={{ value }}; unset "$n"', 'a[$(echo injected >&2)]', $evaluated];
    yield 'arithmetic after nested quotes' => ['n={{ value }}; echo "$(echo "it\'s")" $((n + 1)) \'c\'', 'a[$(echo injected >&2)]', $evaluated];
    yield 'arithmetic in single quotes of a here-document' => ["n={{ value }}; cat <<EOF\n'\$((n + 1))'\nEOF", 'a[$(echo injected >&2)]', $evaluated];
    yield 'integer variable in a case' => ['n={{ value }}; case a in a) declare -i x=n;; esac', 'a[$(echo injected >&2)]', $evaluated];
    yield 'variable holding a name to test' => ['n={{ value }}; [ -v "$n" ]', 'a[$(echo injected >&2)]', $evaluated];
    yield 'variable holding a name to print to' => ['n={{ value }}; printf -v "$n" a', 'a[$(echo injected >&2)]', $evaluated];

    yield 'here-document' => ["cat <<EOF\n\"\nEOF\necho {{ value }}", 'a b', $nested];
    yield 'inside a parameter expansion' => ['echo "${prefix:-"{{ value }}"}"', 'a b', $nested];
    yield 'dollar quote' => ["echo \$'\\'' {{ value }}", 'a b', 'A "$\'" quote comes before a "{{ name }}" token'];

    $option = 'The command could read the saved value "--output=/evil" as an option';
    yield 'option, unquoted' => ['echo {{ value }}', '--output=/evil', $option];
    yield 'option, in double quotes' => ['echo "{{ value }}"', '--output=/evil', $option];
    yield 'option, in single quotes' => ["echo '{{ value }}'", '--output=/evil', $option];
    yield 'option, after an empty value' => ['echo {{ empty }}{{ value }}', '--output=/evil', $option];

    yield 'option, after an empty quoted part' => ['echo ""{{ value }}', '--output=/evil', $option];
    yield 'option, after a variable' => ['echo $prefix{{ value }}', '--output=/evil', $option];
    yield 'option, after a quoted variable' => ['echo "${prefix}"{{ value }}', '--output=/evil', $option];
    yield 'option, after a variable ending a word' => ['echo a$prefix{{ value }}', '--output=/evil', $option];
    yield 'option, after a dash' => ['echo -{{ value }}', '--output=/evil', $option];
    yield 'option, after an escaped line break' => ["echo \\\n{{ value }}", '--output=/evil', $option];
    yield 'option, after an operator' => ['true;{{ value }}', '--output=/evil', $option];
    yield 'option, after a comment' => ["# \"a\necho {{ value }}", '--output=/evil', $option];
    yield 'negative number' => ['head {{ value }}', '-12', 'The command could read the saved value "-12" as an option'];
    yield 'option name after 1 dash' => ['echo -{{ value }}', 'n', 'The command could read the saved value "n" as an option'];
    yield 'option name after 2 dashes' => ['echo --{{ value }}', 'insecure', 'The command could read the saved value "insecure" as an option'];
    yield 'option name after a variable and a dash' => ['echo $prefix-{{ value }}', 'n', 'The command could read the saved value "n" as an option'];
    yield 'option in a cluster' => ['echo -s{{ value }}', 'k', 'The command could read the saved value "k" as an option'];
    yield 'rest of an option name' => ['echo --ins{{ value }}', 'ecure', 'The command could read the saved value "ecure" as an option'];
    yield 'NUL byte' => ['echo {{ value }}', "a\0b", 'The value of the token "{{ value }}" holds a NUL byte, which a command cannot receive.'];
    yield 'arithmetic split by an escaped line break' => ["echo \$\\\n[ {{ value }} ]", 'a b', $nested];
    yield 'substitution split by an escaped line break' => ["echo $\\\n(printf %s {{ value }})", 'a b', $nested];

    yield 'after a nested parameter expansion' => ['echo ${a:-${b}}{{ value }}', '--output=/evil', $option];
    yield 'inside a nested parameter expansion' => ['echo ${a:-${b}{{ value }}}', 'a b', $nested];
    yield 'after a parameter expansion with a quoted brace' => ['echo "${a:-"}"}"{{ value }}', 'a b', $nested];
    yield 'option, in a brace expansion' => ['echo {{{ value }},b}', '--output=/evil', $option];
    yield 'option, later in a brace expansion' => ['echo {a,{{ value }}}', '--output=/evil', $option];

    $arithmetic = 'The shell would evaluate the saved value of the token "{{ value }}" as arithmetic.';
    yield 'numeric comparison, value first' => ['[[ {{ value }} -eq 1 ]]', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'numeric comparison, value last' => ['[[ 1 -lt "{{ value }}" ]]', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'numeric comparison after quoted text' => ['[[ "a" -eq "{{ value }}" ]]', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'numeric comparison after a comment with a quote' => ["# don't\n[[ {{ value }} -eq 1 ]]", 'a[$(echo injected >&2)]', $arithmetic];
    yield 'numeric comparison after an escaped space and a hash' => ['echo a\\ #b; [[ {{ value }} -eq 1 ]]', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'numeric comparison after a comment on a continued line' => ["echo \\\n# don't\n[[ {{ value }} -eq 1 ]]", 'a[$(echo injected >&2)]', $arithmetic];

    yield 'array subscript in a quoted argument' => ['declare "list[{{ value }}]=1"', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'let' => ['let x={{ value }}', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'let, quoted and after an operator' => ['true && let "x={{ value }}"', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'let, after a keyword' => ['if let x={{ value }}; then true; fi', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'integer variable with declare' => ['declare -i x={{ value }}', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'integer variable with typeset and 2 options' => ['typeset -r -gi "x={{ value }}"', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'integer variable with local' => ['f() { local -i x={{ value }}; }; f', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'integer variable assigned later' => ['declare -i x; x={{ value }}', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'variable name to unset' => ['unset {{ value }}', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'variable name in a test' => ['[ -v "{{ value }}" ]', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'variable name to print to' => ['printf -v "{{ value }}" a', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'variable test' => ['[[ -v {{ value }} ]]', 'a[$(echo injected >&2)]', $arithmetic];
    yield 'array subscript' => ['list[{{ value }}]=1', 'a[$(echo injected >&2)]', $arithmetic];

    yield 'name reference' => ['declare -n ref={{ value }}; echo "$ref"', 'abc', $arithmetic];
    yield 'name reference to a variable' => ['n={{ value }}; declare -n ref=$n', 'abc', $evaluated];
    yield 'array subscript in a list' => ['list=([{{ value }}]=1)', 'abc', $arithmetic];
    yield 'variable name to read into' => ['read "{{ value }}" < /dev/null', 'abc', $arithmetic];
    yield 'variable name to read lines into' => ['mapfile {{ value }} < /dev/null', 'abc', $arithmetic];
    yield 'subscript of a quoted name to print to' => ['printf -v "list[{{ value }}]" a', 'abc', $arithmetic];
    yield 'subscript of a quoted name in a test' => ['[ -v "list[{{ value }}]" ]', 'abc', $arithmetic];
    yield 'numeric comparison after a continued word and a hash' => ["echo a\\\n#b; [[ {{ value }} -eq 1 ]]", 'abc', $arithmetic];

    yield 'variable holding a name to read into' => ['n={{ value }}; read "$n" < /dev/null', 'abc', $evaluated];
    yield 'variable holding a name to declare' => ['n={{ value }}; declare "$n"', 'abc', $evaluated];
    yield 'subscript of a name to declare' => ['n={{ value }}; declare "list[n]=1"', 'abc', $evaluated];
    yield 'subscript of a name to test' => ['n={{ value }}; [ -v "list[n]" ]', 'abc', $evaluated];
    yield 'subscript in a list' => ['n={{ value }}; list=([n]=1)', 'abc', $evaluated];
    yield 'prompt expansion' => ['n={{ value }}; set -- "$n"; echo "${@@P}"', 'abc', $evaluated];
    yield 'slice of the arguments' => ['n={{ value }}; echo "${@:n}"', 'abc', $evaluated];
    yield 'arithmetic after an escaped space and a hash' => ['n={{ value }}; echo a\\ #b $((n + 1))', 'abc', $evaluated];

    yield 'option in a variable' => ['n={{ value }}; echo "$n"', '--output=/evil', 'The command could read the saved value "--output=/evil" as an option, because the variable "n" holds it and the value starts with "-".'];
    yield 'several words in a variable' => ['n={{ value }}; echo $n', 'a b', 'The shell would split the saved value "a b", because the command uses the variable "n" without quotes. Write "$n" in double quotes.'];

    yield 'backslash before the token' => ['echo \\{{ value }}', 'a b', 'A backslash comes right before a "{{ name }}" token'];
  }

  /**
   * Tests a command whose token names hold shell syntax.
   *
   * @param string $name
   *   The name of the saved value.
   * @param string $command
   *   The command, with '%s' for the token.
   * @param string $message
   *   The start of the failure message.
   */
  #[DataProvider('dataProviderNameOfSavedValueIsNoShellSyntax')]
  public function testNameOfSavedValueIsNoShellSyntax(string $name, string $command, string $message): void {
    $this->testObject->savedValueSet($name, 'abc');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($message);

    $this->testObject->commandRun(sprintf($command, '{{ ' . $name . ' }}'));
  }

  public static function dataProviderNameOfSavedValueIsNoShellSyntax(): \Iterator {
    $evaluated = 'The command evaluates a variable as arithmetic';
    yield 'hash' => ['order #1', 'n=%s; echo $((n + 1))', $evaluated];
    yield 'single quote' => ["customer's total", 'n=%s; echo $((n + 1))', $evaluated];
    yield 'double quote' => ['5" pipe', 'n=%s; echo $((n + 1))', $evaluated];
    yield 'bracket' => ['a]b', 'list[%s]=1', 'The shell would evaluate the saved value'];
  }

  /**
   * Tests that a leading dash is kept where it can't start an option.
   *
   * @param string $command
   *   The command, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param string $expected
   *   The standard output.
   */
  #[DataProvider('dataProviderSavedValueKeepsLeadingDash')]
  public function testSavedValueKeepsLeadingDash(string $command, string $value, string $expected): void {
    $this->testObject->savedValueSet('value', $value);

    $this->testObject->commandRun($command);

    $this->assertSame($expected, $this->testObject->testGetStdout());
  }

  public static function dataProviderSavedValueKeepsLeadingDash(): \Iterator {
    yield 'inside a word' => ["printf '<%s>' name={{ value }}", '--x', '<name=--x>'];
    yield 'inside an option' => ["printf '<%s>' --limit={{ value }}", '-1', '<--limit=-1>'];
    yield 'after a space in quotes' => ["printf '<%s>' \"a {{ value }}\"", '-jane', '<a -jane>'];
    yield 'after a variable and text' => ["unset prefix; printf '<%s>' \"\${prefix}a{{ value }}\"", '-jane', '<a-jane>'];
    yield 'after a literal backslash in quotes' => ["printf '%s' \"\\-{{ value }}\"", '-x', '\\--x'];
    yield 'empty value after a dash' => ["printf '%s' x -{{ value }}", '', 'x-'];
    yield 'after digits' => ["n={{ value }}; printf '%s' $((n + 1))", '5', '6'];
    yield 'in a comment' => ["printf a # {{ value }}", '--x', 'a'];
    yield 'in JSON inside quotes' => ["printf '%s' '{\"id\":{{ value }}}'", '-5', '{"id":-5}'];
    yield 'in a JSON list inside quotes' => ["printf '%s' '{\"id\":[1,{{ value }}]}'", '-5', '{"id":[1,-5]}'];
    yield 'after a parameter expansion and text' => ["printf '%s' \"\${missing:-\${other}}a{{ value }}\"", '-x', 'a-x'];
    yield 'in a numeric test' => ["[ '-lt' = {{ value }} ] || printf no", 'a', 'no'];
    yield 'before a string comparison' => ["test a{{ value }} = a-x && printf yes", '-x', 'yes'];
  }

  /**
   * Tests that the text before a token doesn't change how a value is quoted.
   *
   * @param string $command
   *   The command, with a token naming the value.
   * @param string $expected
   *   The standard output.
   */
  #[DataProvider('dataProviderSavedValueStaysInOneWord')]
  public function testSavedValueStaysInOneWord(string $command, string $expected): void {
    $this->testObject->savedValueSet('value', 'a  b');

    $this->testObject->commandRun($command);

    $this->assertSame($expected, $this->testObject->testGetStdout());
  }

  public static function dataProviderSavedValueStaysInOneWord(): \Iterator {
    yield 'double quote in a comment' => ["# \"\nprintf '<%s>' {{ value }}", '<a  b>'];
    yield 'single quote in a comment' => ["true # it's\nprintf '<%s>' {{ value }}", '<a  b>'];
    yield 'hash inside a word' => ["printf '<%s>' a#\"{{ value }}\"", '<a#a  b>'];
    yield 'dollar sign in double quotes' => ["printf '<%s>' \"\${{ value }}\"", '<$a  b>'];
    yield 'unquoted dollar sign' => ["printf '<%s>' \${{ value }}", '<$a  b>'];
    yield 'unquoted dollar sign before an escaped line break' => ["printf '<%s>' \$\\\n{{ value }}", '<$a  b>'];
    yield 'escaped dollar sign' => ["printf '<%s>' \\\${{ value }}", '<$a  b>'];
    yield 'escaped dollar sign before a quote' => ["printf '<%s>' \\$'{{ value }}'", '<$a  b>'];
    yield 'dollar sign ending a single-quoted part' => ["printf '<%s>' 'x$' {{ value }}", '<x$><a  b>'];
  }

  public function testCommandWithSavedValueInheritsTheEnvironment(): void {
    $this->testObject->savedValueSet('first', 'one');
    $this->testObject->savedValueSet('second', 'two');

    $this->testObject->commandRun("printf '%s|%s|%s|%s' {{ first }} {{ second }} '{{ other }}' \"\$PATH\"");

    $this->assertSame('one|two|{{ other }}|' . getenv('PATH'), $this->testObject->testGetStdout());
  }

  public function testSavedValueIsNotReadAsVariable(): void {
    $this->testObject->savedValueSet('min', '$5');
    $this->testObject->savedValueSet('max', '$10');

    $this->testObject->commandRun("printf '%s' {{ min }}-{{ max }}");

    $this->assertSame('$5-$10', $this->testObject->testGetStdout());
  }

  public function testCommandWithSavedValueKeepsEmptyVariables(): void {
    $previous = getenv('BEHAT_STEPS_SAVED_VALUE_1');
    putenv('BEHAT_STEPS_TEST_EMPTY=');
    putenv('BEHAT_STEPS_SAVED_VALUE_1=outer');
    $this->testObject->savedValueSet('empty', '');

    try {
      $this->testObject->commandRun('set -u; printf "<%s><%s>" "$BEHAT_STEPS_TEST_EMPTY" {{ empty }}');

      $this->assertSame('<><>', $this->testObject->testGetStdout());
      $this->assertSame('outer', getenv('BEHAT_STEPS_SAVED_VALUE_1'));
    }
    finally {
      putenv('BEHAT_STEPS_TEST_EMPTY');
      putenv($previous === FALSE ? 'BEHAT_STEPS_SAVED_VALUE_1' : 'BEHAT_STEPS_SAVED_VALUE_1=' . $previous);
    }
  }

  public function testSaveOutputRequiresCommand(): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('No command has been run.');

    $this->testObject->commandSaveOutput('output');
  }

  public function testRunCapturesErrorOutputSeparately(): void {
    $this->testObject->commandRun('echo oops >&2');

    $this->assertStringContainsString('oops', $this->testObject->testGetStderr());
    $this->assertSame('', trim($this->testObject->testGetStdout()));

    $this->testObject->commandAssertErrorOutputContains('oops');
    $this->testObject->commandAssertOutputNotContains('oops');
  }

  public function testRunCapturesNonZeroExitCode(): void {
    $this->testObject->commandRun('exit 3');

    $this->assertSame(3, $this->testObject->testGetExitCode());

    $this->testObject->commandAssertFailure();
    $this->testObject->commandAssertExitCodeEquals('3');
  }

  public function testRunReplacesPreviousState(): void {
    $this->testObject->commandRun('echo one');
    $this->testObject->commandRun('echo two');

    $this->assertStringContainsString('two', $this->testObject->testGetStdout());
    $this->assertStringNotContainsString('one', $this->testObject->testGetStdout());
  }

  public function testBeforeScenarioResetsState(): void {
    $this->testObject->commandRun('echo hello');
    $this->testObject->commandBeforeScenario($this->createBeforeScenarioScope());

    $this->assertNull($this->testObject->testGetExitCode());
    $this->assertSame('', $this->testObject->testGetStdout());
  }

  public function testAfterScenarioResetsState(): void {
    $this->testObject->commandRun('echo hello');
    $this->testObject->commandAfterScenario($this->createAfterScenarioScope());

    $this->assertNull($this->testObject->testGetExitCode());
    $this->assertSame('', $this->testObject->testGetStdout());
    $this->assertSame('', $this->testObject->testGetStderr());
    $this->assertSame(0.0, $this->testObject->testGetDuration());
  }

  public function testTimeoutTerminatesLongRunningCommand(): void {
    $this->testObject->timeoutOverride = 1;

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('timed out after 1 seconds');

    $this->testObject->commandRun('sleep 30');
  }

  #[DataProvider('dataProviderAssertionFailures')]
  public function testAssertionFailures(?string $command, string $method, array $args, string $exception_class, string $expected_message): void {
    if ($command !== NULL) {
      $this->testObject->commandRun($command);
    }

    try {
      $this->testObject->{$method}(...$args);
    }
    catch (\Exception $exception) {
      $this->assertSame($exception_class, $exception::class);
      $this->assertStringContainsString($expected_message, $exception->getMessage());

      return;
    }

    $this->fail(sprintf('Expected "%s" to throw an exception, but none was thrown.', $method));
  }

  public static function dataProviderAssertionFailures(): array {
    return [
      'succeed on a failed command' => ['exit 1', 'commandAssertSuccess', [], AssertionException::class, 'Expected the command to succeed, but it exited with code 1.'],
      'fail on a successful command' => ['echo hello', 'commandAssertFailure', [], AssertionException::class, 'Expected the command to fail, but it exited with code 0.'],
      'exit code mismatch' => ['echo hello', 'commandAssertExitCodeEquals', ['3'], AssertionException::class, 'Expected the command to exit with code 3, but it exited with code 0.'],
      'output does not contain' => ['echo hello', 'commandAssertOutputContains', ['goodbye'], AssertionException::class, 'Expected the command output to contain "goodbye"'],
      'output unexpectedly contains' => ['echo hello', 'commandAssertOutputNotContains', ['hello'], AssertionException::class, 'Expected the command output to not contain "hello"'],
      'output does not equal' => ['echo hello', 'commandAssertOutputEquals', ['goodbye'], AssertionException::class, 'Expected the command output to be "goodbye", but got "hello".'],
      'error output does not contain' => ['echo hello', 'commandAssertErrorOutputContains', ['missing'], AssertionException::class, 'Expected the command error output to contain "missing"'],
      'duration exceeds the limit' => ['sleep 1', 'commandAssertDurationLessThan', ['0.5'], AssertionException::class, 'Expected the command to complete in less than 0.5 seconds'],
      'duration below the floor' => ['echo fast', 'commandAssertDurationMoreThan', ['5'], AssertionException::class, 'Expected the command to complete in more than 5 seconds'],
      'assertion before any command' => [NULL, 'commandAssertSuccess', [], \RuntimeException::class, 'No command has been run.'],
      'non-integer exit code word' => ['echo hello', 'commandAssertExitCodeEquals', ['three'], \RuntimeException::class, 'The exit code must be an integer, but "three" was given.'],
      'non-integer exit code float' => ['echo hello', 'commandAssertExitCodeEquals', ['3.5'], \RuntimeException::class, 'The exit code must be an integer, but "3.5" was given.'],
      'non-numeric less-than duration' => ['echo hello', 'commandAssertDurationLessThan', ['three'], \RuntimeException::class, 'The duration must be a number, but "three" was given.'],
      'non-numeric more-than duration' => ['echo hello', 'commandAssertDurationMoreThan', ['three'], \RuntimeException::class, 'The duration must be a number, but "three" was given.'],
      'negative more-than duration' => ['echo hello', 'commandAssertDurationMoreThan', ['-1'], \RuntimeException::class, 'The duration must be 0 or greater, but "-1" was given.'],
    ];
  }

}

/**
 * Test implementation of CommandTrait.
 */
class CommandTraitTestImplementation extends WebRawContext {

  use CommandTrait;

  /**
   * The command timeout, in seconds, used by the trait.
   */
  public int $timeoutOverride = 300;

  /**
   * {@inheritdoc}
   */
  protected function commandGetTimeout(): int {
    return $this->timeoutOverride;
  }

  public function testGetExitCode(): ?int {
    return $this->commandExitCode;
  }

  public function testGetStdout(): string {
    return $this->commandStdout;
  }

  public function testGetStderr(): string {
    return $this->commandStderr;
  }

  public function testGetDuration(): float {
    return $this->commandDuration;
  }

}
