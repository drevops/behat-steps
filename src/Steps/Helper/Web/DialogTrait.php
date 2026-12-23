<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Behat\Hook\Scope\BeforeStepScope;
use Behat\Hook\BeforeScenario;
use Behat\Hook\BeforeStep;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;

/**
 * Answers the browser dialogs of a page and records their messages.
 *
 * Replaces `window.alert()`, `window.confirm()` and `window.prompt()` with
 * functions that record the message and return the configured answer. The
 * replacement is installed before every step, so it lasts for the scenario.
 *
 * Recording starts with a scenario that has a step naming a dialog, and any
 * other scenario keeps the browser's own dialogs.
 *
 * Skip the hooks with tag: `@behat-steps-skip:DialogTrait`. A step that sets an
 * answer then replaces the dialogs of the open page only, and nothing is
 * recorded.
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait DialogTrait {

  use StringTrait;

  /**
   * Text a dialog step opens with, which starts the recording.
   */
  protected const string DIALOG_STEP_PATTERN = '/^I (accept all confirmation dialogs|decline all confirmation dialogs|answer all prompt dialogs with|should see the dialog message|should not see the dialog message)\b/';

  /**
   * Script that installs the dialog functions and drains the messages.
   *
   * Takes the recording id, the confirmation answer and the prompt answer as
   * JSON. Session storage keeps a message across a page load. The page's own
   * memory replaces it where the browser denies storage, as on a blank page.
   */
  protected const string DIALOG_SCRIPT = <<<'JS'
    return (function (id, confirmAnswer, promptAnswer) {
      var key = 'behatStepsDialogs';

      function readStored() {
        try {
          var stored = JSON.parse(window.sessionStorage.getItem(key));
          return stored && stored.id === id ? stored.messages : [];
        }
        catch (error) {
          return [];
        }
      }

      function record(message) {
        var text = message === undefined ? '' : String(message);
        try {
          window.sessionStorage.setItem(key, JSON.stringify({id: id, messages: readStored().concat(text)}));
        }
        catch (error) {
          window[key].messages.push(text);
        }
      }

      var memory = window[key] && window[key].id === id ? window[key].messages : [];
      var messages = readStored().concat(memory);

      window[key] = {id: id, messages: []};
      try {
        window.sessionStorage.removeItem(key);
      }
      catch (error) {
        // The browser denies storage, so there is nothing to remove.
      }

      window.alert = function (message) {
        record(message);
      };
      window.confirm = function (message) {
        record(message);
        return confirmAnswer;
      };
      window.prompt = function (message) {
        record(message);
        return promptAnswer;
      };

      return JSON.stringify(messages);
    })(%s, %s, %s);
    JS;

  /**
   * Whether the scenario takes the hooks of this trait.
   */
  protected bool $dialogEnabled = TRUE;

  /**
   * Identifies the messages of this recording, or NULL before it starts.
   */
  protected ?string $dialogRecordingId = NULL;

  /**
   * The answer to every confirmation.
   */
  protected bool $dialogConfirmationAnswer = FALSE;

  /**
   * The answer to every prompt, or NULL to dismiss it.
   */
  protected ?string $dialogPromptAnswer = NULL;

  /**
   * Messages collected from the pages of the scenario, in order.
   *
   * @var array<int, string>
   */
  protected array $dialogMessages = [];

  /**
   * Start the recording for a scenario that has a step naming a dialog.
   *
   * An alert can open before the first dialog step runs, so the scenario's
   * steps decide.
   */
  #[BeforeScenario]
  public function dialogBeforeScenario(BeforeScenarioScope $scope): void {
    $this->dialogEnabled = !$this->skipTag(__TRAIT__, $scope);

    $steps = [...($scope->getFeature()->getBackground()?->getSteps() ?? []), ...$scope->getScenario()->getSteps()];

    foreach ($steps as $step) {
      if (preg_match(self::DIALOG_STEP_PATTERN, $step->getText()) === 1) {
        $this->dialogStartRecording();

        return;
      }
    }
  }

  /**
   * Install the dialog functions on the page the step acts on.
   */
  #[BeforeStep]
  public function dialogBeforeStep(BeforeStepScope $scope): void {
    if (!$this->dialogIsRecording()) {
      return;
    }

    try {
      $this->dialogSync();
    }
    catch (UnsupportedDriverActionException) {
      // The dialog step reports the browser driver, so an earlier step passes.
    }
  }

  /**
   * Record the dialogs that open from the next step on.
   *
   * A scenario with a step naming a dialog records from its start. Call this
   * from a step that opens a dialog and whose text names none.
   */
  public function dialogStartRecording(): void {
    $this->dialogRecordingId ??= bin2hex(random_bytes(8));
  }

  /**
   * Answer every confirmation the same way for the rest of the scenario.
   *
   * @param bool $is_accepted
   *   TRUE to accept each confirmation, or FALSE to decline it.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   */
  public function dialogAnswerConfirmations(bool $is_accepted): void {
    $this->dialogConfirmationAnswer = $is_accepted;

    $this->dialogStartRecording();
    $this->dialogSync();
  }

  /**
   * Answer every prompt with a value for the rest of the scenario.
   *
   * @param string $value
   *   The value to answer with.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   */
  public function dialogAnswerPrompts(string $value): void {
    $this->dialogPromptAnswer = $value;

    $this->dialogStartRecording();
    $this->dialogSync();
  }

  /**
   * Return the message of every dialog recorded in this scenario.
   *
   * @return array<int, string>
   *   The messages, in the order the dialogs opened.
   *
   * @throws \RuntimeException
   *   When the scenario does not record dialogs.
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   */
  public function dialogGetMessages(): array {
    if (!$this->dialogIsRecording()) {
      throw new \RuntimeException('The dialog messages are not recorded. Remove the skip tag of DialogTrait, or call dialogStartRecording() before the step that opens the dialog.');
    }

    $this->dialogSync();

    return $this->dialogMessages;
  }

  /**
   * Assert that a dialog with a message opened.
   *
   * @param string $message
   *   The whole message. Any run of whitespace counts as 1 space.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no recorded message matches.
   */
  public function dialogAssertMessageExists(string $message): void {
    $messages = $this->dialogGetMessages();

    if (!$this->dialogHasMessage($message, $messages)) {
      throw new ExpectationException(sprintf('The dialog message "%s" did not appear. %s', $message, $this->dialogFormatMessages($messages)), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that no dialog with a message opened.
   *
   * @param string $message
   *   The whole message. Any run of whitespace counts as 1 space.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When a recorded message matches.
   */
  public function dialogAssertMessageNotExists(string $message): void {
    $messages = $this->dialogGetMessages();

    if ($this->dialogHasMessage($message, $messages)) {
      throw new ExpectationException(sprintf('The dialog message "%s" appeared, but it should not. %s', $message, $this->dialogFormatMessages($messages)), $this->getSession()->getDriver());
    }
  }

  /**
   * Whether the dialogs of this scenario are recorded.
   */
  protected function dialogIsRecording(): bool {
    return $this->dialogEnabled && $this->dialogRecordingId !== NULL;
  }

  /**
   * Install the dialog functions and collect the messages recorded so far.
   *
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot run JavaScript.
   */
  protected function dialogSync(): void {
    $script = sprintf(self::DIALOG_SCRIPT, json_encode($this->dialogRecordingId), json_encode($this->dialogConfirmationAnswer), json_encode($this->dialogPromptAnswer));
    $messages = json_decode((string) $this->getSession()->evaluateScript($script), TRUE);

    if (is_array($messages)) {
      $this->dialogMessages = [...$this->dialogMessages, ...array_values($messages)];
    }
  }

  /**
   * Whether a message is among the recorded ones.
   *
   * @param string $message
   *   The message to look for.
   * @param array<int, string> $messages
   *   The recorded messages.
   */
  protected function dialogHasMessage(string $message, array $messages): bool {
    return in_array($this->stringNormalizeWhitespace($message), array_map($this->stringNormalizeWhitespace(...), $messages), TRUE);
  }

  /**
   * Format the recorded messages for a failure message.
   *
   * @param array<int, string> $messages
   *   The recorded messages.
   *
   * @return string
   *   A sentence listing the messages.
   */
  protected function dialogFormatMessages(array $messages): string {
    if ($messages === []) {
      return 'No dialog messages were recorded.';
    }

    // A message can hold terminal escape sequences.
    $printable = array_map(static fn(string $message): string => trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', $message)), $messages);

    return sprintf('The recorded dialog messages are: "%s".', implode('", "', $printable));
  }

}
