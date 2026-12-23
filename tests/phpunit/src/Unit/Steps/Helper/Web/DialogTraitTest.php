<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Helper\Web;

use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Behat\Hook\Scope\BeforeStepScope;
use Behat\Gherkin\Node\BackgroundNode;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\ScenarioNode;
use Behat\Gherkin\Node\StepNode;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use Behat\Testwork\Environment\Environment;
use DrevOps\BehatSteps\Steps\Helper\Web\DialogTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests answering and recording the browser dialogs.
 */
#[CoversTrait(DialogTrait::class)]
class DialogTraitTest extends UnitTestCase {

  /**
   * A test implementation of DialogTrait.
   */
  protected DialogTraitTestImplementation $testObject;

  /**
   * Scripts the session evaluated, in order.
   *
   * @var array<int, string>
   */
  protected array $scripts = [];

  /**
   * Messages each evaluated script returns, 1 list per call.
   *
   * @var array<int, array<int, string>>
   */
  protected array $recorded = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $session = $this->createStub(Session::class);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));
    $session->method('evaluateScript')->willReturnCallback(function (string $script): string {
      $this->scripts[] = $script;

      return (string) json_encode(array_shift($this->recorded) ?? []);
    });

    $this->testObject = $this->createContext($session);
  }

  /**
   * Tests that a step naming a dialog starts the recording.
   *
   * @param array<int, string> $background
   *   The step texts of the background.
   * @param array<int, string> $steps
   *   The step texts of the scenario.
   * @param list<string> $tags
   *   The scenario tags.
   * @param bool $expected
   *   Whether a step runs the script.
   */
  #[DataProvider('dataProviderScenarioStartsRecording')]
  public function testScenarioStartsRecording(array $background, array $steps, array $tags, bool $expected): void {
    $this->testObject->dialogBeforeScenario($this->createScopeForSteps($background, $steps, $tags));
    $this->testObject->dialogBeforeStep($this->createStepScope());

    $this->assertCount($expected ? 1 : 0, $this->scripts);
  }

  public static function dataProviderScenarioStartsRecording(): \Iterator {
    yield 'no steps' => [[], [], [], FALSE];
    yield 'no dialog step' => [[], ['I press the button "Save"', 'I should see the text "Saved" in the modal'], [], FALSE];
    yield 'dialog step quoted in another step' => [[], ['I should see the text "I accept all confirmation dialogs" in the modal', 'I should see the heading "The dialog message"'], [], FALSE];
    yield 'accepted confirmations' => [[], ['I accept all confirmation dialogs'], [], TRUE];
    yield 'declined confirmations' => [[], ['I decline all confirmation dialogs'], [], TRUE];
    yield 'answered prompts' => [[], ['I answer all prompt dialogs with "Report"'], [], TRUE];
    yield 'expected message after other steps' => [[], ['I press the button "Preview"', 'I should see the dialog message "Ready"'], [], TRUE];
    yield 'unexpected message' => [[], ['I should not see the dialog message "Ready"'], [], TRUE];
    yield 'dialog step in the background' => [['I accept all confirmation dialogs'], ['I press the button "Save"'], [], TRUE];
    yield 'skipped trait' => [[], ['I accept all confirmation dialogs'], ['behat-steps-skip:DialogTrait'], FALSE];
  }

  public function testAnswerOfSkippedTraitReachesOnlyTheOpenPage(): void {
    $this->testObject->dialogBeforeScenario($this->createScopeForSteps([], ['I accept all confirmation dialogs'], ['behat-steps-skip:DialogTrait']));
    $this->testObject->dialogAnswerConfirmations(TRUE);
    $this->testObject->dialogBeforeStep($this->createStepScope());

    $this->assertCount(1, $this->scripts);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The dialog messages are not recorded.');

    $this->testObject->dialogGetMessages();
  }

  /**
   * Tests that each answer reaches the script as a JavaScript literal.
   *
   * @param \Closure $answer
   *   Sets the answers on the context.
   * @param non-empty-string $expected
   *   The answers the last script ends with.
   */
  #[DataProvider('dataProviderAnswersReachTheScript')]
  public function testAnswersReachTheScript(\Closure $answer, string $expected): void {
    $answer($this->testObject);
    $this->testObject->dialogBeforeStep($this->createStepScope());

    $this->assertStringEndsWith($expected, (string) end($this->scripts));
  }

  public static function dataProviderAnswersReachTheScript(): \Iterator {
    yield 'no answer' => [static fn(DialogTraitTestImplementation $context) => $context->dialogStartRecording(), ', false, null);'];
    yield 'accepted' => [static fn(DialogTraitTestImplementation $context) => $context->dialogAnswerConfirmations(TRUE), ', true, null);'];
    yield 'declined' => [static fn(DialogTraitTestImplementation $context) => $context->dialogAnswerConfirmations(FALSE), ', false, null);'];
    yield 'prompt' => [static fn(DialogTraitTestImplementation $context) => $context->dialogAnswerPrompts('Report "1"'), ', false, "Report \"1\"");'];
    yield 'empty prompt' => [static fn(DialogTraitTestImplementation $context) => $context->dialogAnswerPrompts(''), ', false, "");'];
  }

  public function testMessagesAccumulateAcrossPages(): void {
    $this->recorded = [['First'], [], ['Second', 'Third']];

    $this->testObject->dialogStartRecording();
    $this->testObject->dialogBeforeStep($this->createStepScope());
    $this->testObject->dialogBeforeStep($this->createStepScope());

    $this->testObject->dialogGetMessages();

    $this->assertSame(['First', 'Second', 'Third'], $this->testObject->dialogGetMessages());
  }

  public function testRecordingKeepsItsIdWithinTheScenario(): void {
    $this->testObject->dialogStartRecording();
    $this->testObject->dialogBeforeStep($this->createStepScope());
    $this->testObject->dialogStartRecording();
    $this->testObject->dialogBeforeStep($this->createStepScope());

    $this->assertCount(2, $this->scripts);
    $this->assertSame($this->scripts[0], $this->scripts[1]);
  }

  public function testMessagesOfUnrecordedScenarioAreRejected(): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('The dialog messages are not recorded.');

    $this->testObject->dialogGetMessages();
  }

  /**
   * Tests that a message matches in full, whatever its whitespace.
   *
   * @param array<int, string> $recorded
   *   The recorded messages.
   * @param string $message
   *   The message to assert.
   * @param bool $is_found
   *   Whether the message matches a recorded one.
   * @param string $expected
   *   The sentence listing the recorded messages.
   */
  #[DataProvider('dataProviderAssertMessage')]
  public function testAssertMessage(array $recorded, string $message, bool $is_found, string $expected): void {
    $this->recorded = [$recorded];
    $this->testObject->dialogStartRecording();

    [$passing, $failing] = $is_found ? ['dialogAssertMessageExists', 'dialogAssertMessageNotExists'] : ['dialogAssertMessageNotExists', 'dialogAssertMessageExists'];

    $this->testObject->{$passing}($message);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage(sprintf('The dialog message "%s" %s. %s', $message, $is_found ? 'appeared, but it should not' : 'did not appear', $expected));

    $this->testObject->{$failing}($message);
  }

  public static function dataProviderAssertMessage(): \Iterator {
    yield 'nothing recorded' => [[], 'Ready', FALSE, 'No dialog messages were recorded.'];
    yield 'same message' => [['Ready'], 'Ready', TRUE, 'The recorded dialog messages are: "Ready".'];
    yield 'line break' => [["Delete?\nIt is final."], 'Delete? It is final.', TRUE, 'The recorded dialog messages are: "Delete? It is final.".'];
    yield 'part of a message' => [['Ready to go', 'Done'], 'Ready', FALSE, 'The recorded dialog messages are: "Ready to go", "Done".'];
    yield 'another case' => [['ready'], 'Ready', FALSE, 'The recorded dialog messages are: "ready".'];
    yield 'control characters' => [["\x1b[2JReady"], 'Ready', FALSE, 'The recorded dialog messages are: "[2JReady".'];
    yield 'empty message' => [[''], '', TRUE, 'The recorded dialog messages are: "".'];
  }

  public function testHookToleratesDriverWithoutJavascript(): void {
    $driver = $this->createStub(DriverInterface::class);
    $session = $this->createStub(Session::class);
    $session->method('getDriver')->willReturn($driver);
    $session->method('evaluateScript')->willThrowException(new UnsupportedDriverActionException('JS is not supported by %s', $driver));

    $context = $this->createContext($session);
    $context->dialogStartRecording();
    $context->dialogBeforeStep($this->createStepScope());

    $this->expectException(UnsupportedDriverActionException::class);

    $context->dialogAssertMessageNotExists('Ready');
  }

  /**
   * Builds a context whose default session is the given one.
   */
  protected function createContext(Session $session): DialogTraitTestImplementation {
    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $context = new DialogTraitTestImplementation();
    $context->setMink($mink);

    return $context;
  }

  /**
   * Builds a BeforeScenario scope over steps with the given texts.
   *
   * @param array<int, string> $background
   *   The step texts of the background.
   * @param array<int, string> $steps
   *   The step texts of the scenario.
   * @param list<string> $tags
   *   The scenario tags.
   */
  protected function createScopeForSteps(array $background, array $steps, array $tags): BeforeScenarioScope {
    $build = static fn(array $texts): array => array_map(static fn(string $text): StepNode => new StepNode('Given', $text, [], 1, 'Given'), $texts);

    $background_node = $background === [] ? NULL : new BackgroundNode(NULL, $build($background), 'Background', 1);
    $scenario = new ScenarioNode('Scenario', $tags, $build($steps), 'Scenario', 1);
    $feature = new FeatureNode('Feature', NULL, [], $background_node, [$scenario], 'Feature', 'en', __FILE__, 1);

    return new BeforeScenarioScope($this->createStub(Environment::class), $feature, $scenario);
  }

  /**
   * Builds a BeforeStep scope.
   */
  protected function createStepScope(): BeforeStepScope {
    $feature = new FeatureNode('Feature', NULL, [], NULL, [], 'Feature', 'en', __FILE__, 1);

    return new BeforeStepScope($this->createStub(Environment::class), $feature, new StepNode('Given', 'a step', [], 1, 'Given'));
  }

}

/**
 * Test implementation of DialogTrait.
 */
class DialogTraitTestImplementation extends WebRawContext {

  use DialogTrait;

}
