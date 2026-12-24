<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Drupal;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\Backend\Capability\MailCapabilityInterface;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Extension\Output\OutputSanitizer;
use DrevOps\BehatSteps\Extension\Prerequisite\Prerequisite;
use DrevOps\BehatSteps\Extension\Tag;
use DrevOps\BehatSteps\Steps\Helper\Web\StringTrait;

/**
 * Test Drupal email functionality with content verification.
 *
 * - Capture and examine outgoing emails with header and body validation.
 * - Follow links and test attachments within email content.
 * - Fail a step whose link is on, or redirects to a page on, a host the `allowed_hosts` extension option leaves out.
 * - Configure mail handler systems for proper test isolation.
 *
 * Skip processing with tag: `@behat-steps-skip:EmailTrait`.
 *
 * Special tags:
 * - `@email` - enable email tracking using a default handler
 * - `@email:{type}` - enable email tracking using a `{type}` handler
 * - `@debug` (enable detailed logs)
 *
 * @title Email
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait EmailTrait {

  use StringTrait;

  /**
   * The tag that collects the scenario's email, with an optional handler type.
   */
  protected const string EMAIL_TAG = 'email';

  /**
   * The tag that prints each collected message as it is read.
   */
  protected const string EMAIL_DEBUG_TAG = 'debug';

  /**
   * The fields of a message the field steps read.
   */
  protected const array EMAIL_FIELDS = ['subject', 'body', 'to', 'from', 'cc', 'bcc'];

  /**
   * List of email handler types.
   *
   * @var array<int, string>
   */
  protected array $emailHandlerTypes = [];

  /**
   * Whether email debug is enabled.
   */
  protected bool $emailDebug = FALSE;

  /**
   * Enable email tracking.
   */
  #[BeforeScenario]
  public function emailBeforeScenario(BeforeScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    $handler_types = Tag::values($scope, self::EMAIL_TAG);

    if (!Tag::has($scope, self::EMAIL_TAG) && $handler_types === []) {
      return;
    }

    $this->backendFor(MailCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__, $scope);

    $this->emailDebug = Tag::has($scope, self::EMAIL_DEBUG_TAG);
    $this->emailHandlerTypes = $handler_types;

    $this->emailEnableCollector();
  }

  /**
   * Disable email tracking.
   */
  #[AfterScenario]
  public function emailAfterScenario(AfterScenarioScope $scope): void {
    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    // The step can enable the system without the '@email' tag, so the teardown
    // checks the enabled handler types instead.
    if (!$this->emailCollectorIsEnabled()) {
      return;
    }

    $this->emailDisableCollector();
  }

  /**
   * Clear test email system queue.
   *
   * @code
   * When the test email system queue is cleared
   * @endcode
   *
   * @actor:system
   */
  #[When('the test email system queue is cleared')]
  public function emailClearTestQueue(): void {
    $this->backendFor(MailCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    if (!$this->emailCollectorIsEnabled()) {
      throw new \RuntimeException('Clearing testing email system queue can be done only when email testing system is activated. Add @email or @email:{type} tag or "When the test email system is enabled" step definition to the scenario.');
    }

    $this->emailClearCollectedMessages();
  }

  /**
   * Follow the link at the 1-based index in an email with the given subject.
   *
   * @code
   * When I follow the link with the index "1" in the email with the subject "Account Verification"
   * @endcode
   *
   * @actor:person
   */
  #[When('I follow the link with the index :index in the email with the subject :subject')]
  public function emailFollowLinkWithIndexWithSubject(string $index, string $subject): void {
    $this->emailFollowLinkWithIndexBySubject($index, $subject, FALSE);
  }

  /**
   * Follow the first link whose URL contains a fragment in an email.
   *
   * A one-time login or confirmation link can be followed without knowing its
   * position in the body.
   *
   * @code
   * When I follow the link with a URL containing "user/reset" in the email
   * @endcode
   *
   * @actor:person
   */
  #[When('I follow the link with a URL containing :partial_url in the email')]
  public function emailFollowLinkWithUrlContaining(string $partial_url): void {
    $link = $this->emailFindLinkContaining($partial_url);

    if ($link === NULL) {
      throw new ExpectationException(sprintf('No email contains a link with "%s" in its URL.', $partial_url), $this->getSession()->getDriver());
    }

    $this->visitAllowedHost($link);
  }

  /**
   * Follow the link at the 1-based index in an email whose subject contains the given substring.
   *
   * @code
   * When I follow the link with the index "1" in the email with a subject containing "Verification"
   * @endcode
   *
   * @actor:person
   */
  #[When('I follow the link with the index :index in the email with a subject containing :partial_subject')]
  public function emailFollowLinkWithIndexWithSubjectContaining(string $index, string $partial_subject): void {
    $this->emailFollowLinkWithIndexBySubject($index, $partial_subject, TRUE);
  }

  /**
   * Enable the test email system.
   *
   * Collects with the handler types named by the scenario's `@email:TYPE` tags,
   * or with the `default` handler when none are named. The system is disabled
   * again once the scenario finishes, unless `@behat-steps-skip:EmailTrait`
   * switches the trait's hooks off.
   *
   * @code
   * When the test email system is enabled
   * @endcode
   *
   * @actor:system
   */
  #[When('the test email system is enabled')]
  public function emailEnableTestSystem(): void {
    $this->emailEnableCollector();
  }

  /**
   * Disable test email system.
   *
   * @code
   * When the test email system is disabled
   * @endcode
   *
   * @actor:system
   */
  #[When('the test email system is disabled')]
  public function emailDisableTestEmailSystem(): void {
    $this->emailDisableCollector();
  }

  /**
   * Assert that an email was sent to an address.
   *
   * @code
   * Then an email should have been sent to the address "user@example.com"
   * @endcode
   *
   * @actor:system
   */
  #[Then('an email should have been sent to the address :address')]
  public function emailAssertMessageSentToAddress(string $address): void {
    $this->emailAssertMessageExistsToAddress($address);
  }

  /**
   * Assert that an email with a subject was sent to an address.
   *
   * 1 email has to match both the subject and the address.
   *
   * @code
   * Then an email with the subject "Your order" should have been sent to the address "user@example.com"
   * @endcode
   *
   * @actor:system
   */
  #[Then('an email with the subject :subject should have been sent to the address :address')]
  public function emailAssertMessageSentToAddressWithSubject(string $subject, string $address): void {
    $this->emailAssertMessageExistsToAddressWithSubject($address, $subject);
  }

  /**
   * Assert the number of emails sent.
   *
   * Counts every collected message since the queue was last cleared.
   *
   * @code
   * Then the number of emails sent should be 2
   * @endcode
   *
   * @actor:system
   */
  #[Then('the number of emails sent should be :count')]
  public function emailAssertMessageCount(string $count): void {
    $count = $this->stringParseInteger($count, 'count', 0);

    $actual = count($this->emailGetCollectedMessages());

    if ($actual !== $count) {
      throw new ExpectationException(sprintf('Expected %d email(s) to have been sent, but %d were found.', $count, $actual), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert the number of emails sent to an address.
   *
   * @code
   * Then the number of emails sent to the address "user@example.com" should be 2
   * @endcode
   *
   * @actor:system
   */
  #[Then('the number of emails sent to the address :address should be :count')]
  public function emailAssertMessageCountToAddress(string $count, string $address): void {
    $count = $this->stringParseInteger($count, 'count', 0);

    $actual = count($this->emailGetMessagesToAddress($address));

    if ($actual !== $count) {
      throw new ExpectationException(sprintf('Expected %d email(s) to have been sent to "%s", but %d were found.', $count, $address, $actual), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert the number of emails sent with a subject.
   *
   * @code
   * Then the number of emails sent with the subject "Welcome" should be 1
   * @endcode
   *
   * @actor:system
   */
  #[Then('the number of emails sent with the subject :subject should be :count')]
  public function emailAssertMessageCountWithSubject(string $count, string $subject): void {
    $count = $this->stringParseInteger($count, 'count', 0);

    $actual = count($this->emailGetMessagesWithSubject($subject));

    if ($actual !== $count) {
      throw new ExpectationException(sprintf('Expected %d email(s) to have been sent with the subject "%s", but %d were found.', $count, $subject, $actual), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that no email was sent.
   *
   * @code
   * Then no emails should have been sent
   * @endcode
   *
   * @actor:system
   */
  #[Then('no emails should have been sent')]
  public function emailAssertMessageNotSent(): void {
    $messages = $this->emailGetCollectedMessages();

    if (count($messages) > 0) {
      throw new ExpectationException('An email was sent, but it should not have been:' . PHP_EOL . $this->emailFormatMessages($messages), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that no email was sent to an address.
   *
   * @code
   * Then no emails should have been sent to the address "user@example.com"
   * @endcode
   *
   * @actor:system
   */
  #[Then('no emails should have been sent to the address :address')]
  public function emailAssertMessageNotSentToAddress(string $address): void {
    $this->emailAssertMessageNotExistsToAddress($address);
  }

  /**
   * Assert that the email message header should contain specified content.
   *
   * @code
   * Then the email header "Subject" should contain:
   * """
   * Account details
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the email header :header should contain:')]
  public function emailAssertMessageHeaderContains(string $header, PyStringNode $string): void {
    $this->emailAssertMessageExistsWithHeaderValue($header, $string, FALSE);
  }

  /**
   * Assert that the whole email message header should be the specified content.
   *
   * Compares the whole header. Only whitespace around it is ignored.
   *
   * @code
   * Then the email header "Subject" should be:
   * """
   * Your Account Details
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the email header :header should be:')]
  public function emailAssertMessageHeaderEquals(string $header, PyStringNode $string): void {
    $this->emailAssertMessageExistsWithHeaderValue($header, $string, TRUE);
  }

  /**
   * Assert that an email was sent to an address with the exact content in the body.
   *
   * 1 email has to match both the address and the content. Compares the whole
   * body. Only whitespace around it is ignored.
   *
   * @code
   * Then an email should have been sent to the address "user@example.com" with the content:
   * """
   * Welcome to our site!
   * Click the link below to verify your account.
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('an email should have been sent to the address :address with the content:')]
  public function emailAssertMessageSentToAddressWithContent(string $address, PyStringNode $string): void {
    $this->emailAssertMessageExistsToAddressWithBody($address, $string, TRUE);
  }

  /**
   * Assert that an email was sent to an address with the body containing specific content.
   *
   * 1 email has to match both the address and the content.
   *
   * @code
   * Then an email should have been sent to the address "user@example.com" with the content containing:
   * """
   * verification link
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('an email should have been sent to the address :address with the content containing:')]
  public function emailAssertMessageSentToAddressWithContentContaining(string $address, PyStringNode $string): void {
    $this->emailAssertMessageExistsToAddressWithBody($address, $string, FALSE);
  }

  /**
   * Assert that at least 1 email sent to an address has a body not containing specific content.
   *
   * Passes when at least 1 email to the address lacks the content. To check
   * that no email to the address has it, use
   * `no emails should have been sent to the address :address with the content containing:`.
   *
   * @code
   * Then an email should have been sent to the address "user@example.com" with the content not containing:
   * """
   * password
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('an email should have been sent to the address :address with the content not containing:')]
  public function emailAssertMessageSentToAddressNotContains(string $address, PyStringNode $string): void {
    $this->emailAssertMessageExistsToAddress($address);

    $messages = $this->emailGetMessagesToAddress($address);

    if (count($this->emailFilterMessagesByFieldValue($messages, 'body', $string, FALSE)) === count($messages)) {
      throw new ExpectationException(sprintf('Unable to find an email sent to the address "%s" where the field "body" should not contain text "%s" retrieved from test email collector.', $address, $string), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that no email was sent to an address with the exact content in the body.
   *
   * Fails only when 1 email names the address as a recipient, "cc" and "bcc"
   * included, and its whole body is the content.
   *
   * @code
   * Then no emails should have been sent to the address "wrong@example.com" with the content:
   * """
   * Welcome to our site!
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('no emails should have been sent to the address :address with the content:')]
  public function emailAssertMessageNotSentToAddressWithContent(string $address, PyStringNode $string): void {
    $this->emailAssertMessageNotExistsToAddressWithBody($address, $string, TRUE);
  }

  /**
   * Assert that no email was sent to an address with the body containing specific content.
   *
   * Fails only when 1 email names the address as a recipient, "cc" and "bcc"
   * included, and its body contains the content.
   *
   * @code
   * Then no emails should have been sent to the address "wrong@example.com" with the content containing:
   * """
   * verification link
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('no emails should have been sent to the address :address with the content containing:')]
  public function emailAssertMessageNotSentToAddressWithContentContaining(string $address, PyStringNode $string): void {
    $this->emailAssertMessageNotExistsToAddressWithBody($address, $string, FALSE);
  }

  /**
   * Assert that the email field should contain a value.
   *
   * @code
   * Then the email field "body" should contain:
   * """
   * Please verify your account
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the email field :field should contain:')]
  public function emailAssertMessageFieldContains(string $field, PyStringNode $string): void {
    $this->emailAssertMessageExistsWithFieldValue($field, $string, FALSE);
  }

  /**
   * Assert that the whole email field should be a value.
   *
   * Compares the whole field. Only whitespace around it is ignored.
   *
   * @code
   * Then the email field "subject" should be:
   * """
   * Account Verification
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the email field :field should be:')]
  public function emailAssertMessageFieldEquals(string $field, PyStringNode $string): void {
    $this->emailAssertMessageExistsWithFieldValue($field, $string, TRUE);
  }

  /**
   * Assert that the email field should not contain a value.
   *
   * @code
   * Then the email field "body" should not contain:
   * """
   * password
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the email field :field should not contain:')]
  public function emailAssertMessageFieldNotContains(string $field, PyStringNode $string): void {
    $this->emailAssertMessageNotExistsWithFieldValue($field, $string, FALSE);
  }

  /**
   * Assert that the whole email field should not be a value.
   *
   * Compares the whole field, so a field that only contains the value passes.
   *
   * @code
   * Then the email field "subject" should not be:
   * """
   * Password Reset
   * """
   * @endcode
   *
   * @actor:system
   */
  #[Then('the email field :field should not be:')]
  public function emailAssertMessageFieldNotEquals(string $field, PyStringNode $string): void {
    $this->emailAssertMessageNotExistsWithFieldValue($field, $string, TRUE);
  }

  /**
   * Assert that a file is attached to an email message with specified subject.
   *
   * @code
   * Then the file "document.pdf" should be attached to the email with the subject "Your document"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the file :filename should be attached to the email with the subject :subject')]
  public function emailAssertMessageContainsAttachmentWithSubject(string $filename, string $subject): void {
    $this->emailAssertMessageContainsAttachmentBySubject($filename, $subject, FALSE);
  }

  /**
   * Assert that a file is attached to an email message with a subject containing the specified substring.
   *
   * @code
   * Then the file "report.xlsx" should be attached to the email with a subject containing "Monthly Report"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the file :filename should be attached to the email with a subject containing :partial_subject')]
  public function emailAssertMessageContainsAttachmentWithSubjectContaining(string $filename, string $partial_subject): void {
    $this->emailAssertMessageContainsAttachmentBySubject($filename, $partial_subject, TRUE);
  }

  /**
   * Assert that a file is attached to an email sent to an address with a subject.
   *
   * 1 email has to match the address, the subject and the file.
   *
   * @code
   * Then the file "invoice.pdf" should be attached to the email sent to the address "user@example.com" with the subject "Your order"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the file :filename should be attached to the email sent to the address :address with the subject :subject')]
  public function emailAssertMessageContainsAttachmentToAddressWithSubject(string $filename, string $address, string $subject): void {
    $this->emailAssertMessageExistsToAddressWithSubject($address, $subject);

    $messages = $this->emailGetMessagesToAddressWithSubject($address, $subject);

    if (!$this->emailHasAttachment($messages, $filename)) {
      throw new ExpectationException(sprintf('The file "%s" is not attached to the email with the subject "%s" sent to the address "%s".', $filename, $subject, $address), $this->getSession()->getDriver());
    }
  }

  /**
   * Follow the link at the 1-based index in the first email with a subject.
   *
   * @param string $index
   *   The link index as provided in the step.
   * @param string $subject
   *   The subject, or the part of it to look for.
   * @param bool $is_partial
   *   Whether to search for a partial subject.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no email matches, the email has no link at the index, or the link
   *   leads to a host that is not allowed.
   * @throws \RuntimeException
   *   When the index is not an integer of 1 or greater.
   */
  protected function emailFollowLinkWithIndexBySubject(string $index, string $subject, bool $is_partial): void {
    $index = $this->stringParseInteger($index, 'link index', 1);

    $message = $this->emailGetMessageBySubject($subject, $is_partial);

    if (isset($message['params']['body']) && is_string($message['params']['body'])) {
      $body = $message['params']['body'];
    }
    // @codeCoverageIgnoreStart
    elseif (is_string($message['body'])) {
      $body = $message['body'];
    }
    else {
      throw new \RuntimeException('No body found in email.');
    }

    // @codeCoverageIgnoreEnd
    $links = static::emailExtractLinks($body);

    if ($links === []) {
      throw new ExpectationException(sprintf('No links were found in the email with subject%s "%s".', $is_partial ? ' containing' : '', $subject), $this->getSession()->getDriver());
    }

    if (count($links) < $index) {
      throw new ExpectationException(sprintf('The link with the index %s was not found among %s links.', $index, count($links)), $this->getSession()->getDriver());
    }

    $this->visitAllowedHost($links[$index - 1]);
  }

  /**
   * Assert that a file is attached to the first email with a subject.
   *
   * @param string $filename
   *   The name of the attached file.
   * @param string $subject
   *   The subject, or the part of it to look for.
   * @param bool $is_partial
   *   Whether to search for a partial subject.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no email matches, or the file is not attached to it.
   */
  protected function emailAssertMessageContainsAttachmentBySubject(string $filename, string $subject, bool $is_partial): void {
    $message = $this->emailGetMessageBySubject($subject, $is_partial);

    if (!$this->emailHasAttachment([$message], $filename)) {
      throw new ExpectationException(sprintf('The file "%s" is not attached to the email with subject%s "%s".', $filename, $is_partial ? ' containing' : '', $subject), $this->getSession()->getDriver());
    }
  }

  /**
   * Check whether a file is attached to any of the given emails.
   *
   * @param array<int|string, array<string, mixed>> $messages
   *   The email messages.
   * @param string $filename
   *   The name of the attached file.
   *
   * @return bool
   *   TRUE when at least 1 email has the file attached.
   */
  protected function emailHasAttachment(array $messages, string $filename): bool {
    foreach ($messages as $message) {
      foreach ($message['params']['attachments'] ?? [] as $attachment) {
        if (($attachment['filename'] ?? NULL) === $filename) {
          return TRUE;
        }
      }
    }

    return FALSE;
  }

  /**
   * Switch every handler type to the test mail collector, and clear it.
   *
   * The handler types default to `default`. The backend records the mail
   * system each type used before, so emailDisableCollector() can restore it.
   */
  public function emailEnableCollector(): void {
    $backend = $this->backendFor(MailCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    $this->emailHandlerTypes = array_values(array_unique($this->emailHandlerTypes ?: ['default']));

    $backend->mailStartCollecting($this->emailHandlerTypes);
    $backend->mailClear();
  }

  /**
   * Restore the mail system of every handler type, and clear the collector.
   */
  public function emailDisableCollector(): void {
    $backend = $this->backendFor(MailCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    $backend->mailStopCollecting();
    $backend->mailClear();

    $this->emailHandlerTypes = [];
  }

  /**
   * Check whether this scenario's collector has replaced a handler type.
   *
   * The check reads the handler types the scenario enabled, so a record left
   * on the site by a run that stopped early is ignored.
   *
   * @param string|null $type
   *   The handler type, or NULL for any handler type.
   *
   * @return bool
   *   TRUE when the scenario's collector has replaced the handler type, or
   *   any handler type when none is given.
   */
  public function emailCollectorIsEnabled(?string $type = NULL): bool {
    if ($type === NULL) {
      return $this->emailHandlerTypes !== [];
    }

    return in_array($type, $this->emailHandlerTypes, TRUE);
  }

  /**
   * Format messages for a failure message, 1 per line.
   *
   * Only the recipient and the subject are shown, because the body and the
   * parameters can hold a login link or an account.
   *
   * @param array<int, array<string, mixed>> $messages
   *   The messages.
   */
  protected function emailFormatMessages(array $messages): string {
    $lines = [];

    foreach ($messages as $message) {
      $to = $this->stringFormatExcerpt($this->emailGetFieldValue($message, 'to'));
      $subject = $this->stringFormatExcerpt($this->emailGetFieldValue($message, 'subject'));
      $lines[] = sprintf('- To "%s" with the subject "%s"', $to, $subject);
    }

    return implode(PHP_EOL, $lines);
  }

  /**
   * Get email messages collected during the test.
   *
   * @return array<int, array<string, mixed>>
   *   Array of collected emails.
   */
  public function emailGetCollectedMessages(): array {
    $backend = $this->backendFor(MailCapabilityInterface::class);

    $this->assertPrerequisites(__TRAIT__);

    $messages = $backend->mailGet();

    foreach ($messages as $index => $message) {
      $messages[$index] = array_change_key_case($message, CASE_LOWER);

      if ($this->emailDebug) {
        printf('----------------------------------------' . PHP_EOL);
        printf('Email message number: %s' . PHP_EOL, $index);
        printf('----------------------------------------' . PHP_EOL);

        foreach (self::EMAIL_FIELDS as $field) {
          $value = $this->emailGetFieldValue($messages[$index], $field);

          printf('Field: %s' . PHP_EOL, $field);
          printf('Value: %s' . PHP_EOL, $value === '' ? '<EMPTY>' : OutputSanitizer::escape($value));
          print PHP_EOL;
        }
      }
    }

    return $messages;
  }

  /**
   * Delete the email messages collected during the test.
   */
  protected function emailClearCollectedMessages(): void {
    $this->backendFor(MailCapabilityInterface::class)->mailClear();
  }

  /**
   * Find the first collected email whose field matches a value.
   *
   * An exact search compares the whole field, ignoring only the whitespace
   * around it. Any other search matches a part of the field, with whitespace
   * collapsed. The "cc" and "bcc" fields are read from the message headers.
   *
   * @param string $field
   *   Field to search in.
   * @param \Behat\Gherkin\Node\PyStringNode $string
   *   String to search for.
   * @param bool $is_exact
   *   Whether to search for an exact match.
   *
   * @return array<string, mixed>|null
   *   Email message or NULL if not found.
   *
   * @throws \RuntimeException
   *   When the field is not an email field.
   */
  public function emailFindMessage(string $field, PyStringNode $string, bool $is_exact = FALSE): ?array {
    $messages = $this->emailFilterMessagesByFieldValue($this->emailGetCollectedMessages(), $field, $string, $is_exact);

    return array_shift($messages);
  }

  /**
   * Filter emails down to those whose field matches a value.
   *
   * @param array<int|string, array<string, mixed>> $messages
   *   The email messages.
   * @param string $field
   *   The field to search in.
   * @param \Behat\Gherkin\Node\PyStringNode $string
   *   The value to search for.
   * @param bool $is_exact
   *   Whether to compare the whole field rather than search in it.
   *
   * @return array<int|string, array<string, mixed>>
   *   The matching email messages, with their keys preserved.
   *
   * @throws \RuntimeException
   *   When the field is not an email field.
   */
  protected function emailFilterMessagesByFieldValue(array $messages, string $field, PyStringNode $string, bool $is_exact): array {
    if (!in_array($field, self::EMAIL_FIELDS, TRUE)) {
      throw new \RuntimeException(sprintf('Invalid email field "%s" was specified for assertion.', $field));
    }

    return array_filter($messages, fn(array $message): bool => $this->emailValueMatches($this->emailGetFieldValue($message, $field), (string) $string, $is_exact));
  }

  /**
   * Check whether a value read from an email matches an expected one.
   *
   * @param string $value
   *   The value read from the email.
   * @param string $expected
   *   The expected value.
   * @param bool $is_exact
   *   TRUE to compare the whole value, ignoring only surrounding whitespace.
   *   FALSE to search in it, with whitespace collapsed.
   *
   * @return bool
   *   TRUE when the value matches.
   */
  protected function emailValueMatches(string $value, string $expected, bool $is_exact): bool {
    if ($is_exact) {
      // The mail system ends a formatted body with a line break and may use
      // "\r\n", which a step argument can't express.
      return trim(str_replace("\r\n", "\n", $value)) === trim(str_replace("\r\n", "\n", $expected));
    }

    return str_contains($this->stringNormalizeWhitespace($value), $this->stringNormalizeWhitespace($expected));
  }

  /**
   * Get the value of an email field.
   *
   * @param array<string, mixed> $message
   *   The email message.
   * @param string $field
   *   The field name. The mail system carries "cc" and "bcc" as headers, so
   *   both are read from there, in any case.
   *
   * @return string
   *   The value, or an empty string when the email doesn't have the field.
   */
  protected function emailGetFieldValue(array $message, string $field): string {
    $values = in_array($field, ['cc', 'bcc'], TRUE) ? array_change_key_case($message['headers'] ?? [], CASE_LOWER) : $message;

    return (string) ($values[$field] ?? '');
  }

  /**
   * Find the field that names an address as a recipient of an email.
   *
   * @param array<string, mixed> $message
   *   The email message.
   * @param string $address
   *   The email address.
   *
   * @return string|null
   *   "to", "cc" or "bcc", or NULL when the address is not a recipient.
   */
  protected function emailFindRecipientField(array $message, string $address): ?string {
    $address = $this->emailExtractAddresses($address)[0];

    foreach (['to', 'cc', 'bcc'] as $field) {
      if (in_array($address, $this->emailExtractAddresses($this->emailGetFieldValue($message, $field)), TRUE)) {
        return $field;
      }
    }

    return NULL;
  }

  /**
   * Extract the bare addresses from a list of recipients.
   *
   * @param string $recipients
   *   The comma-separated recipients, each a bare address or a display name
   *   followed by an address in angle brackets.
   *
   * @return non-empty-list<string>
   *   The address of each recipient, without its display name.
   */
  protected function emailExtractAddresses(string $recipients): array {
    // A quoted display name can contain a comma or an address, so drop the
    // quoted names before splitting. A quoted local part, as in
    // '"jane"@example.com', and an unpaired quote stay in place.
    $unquoted = preg_replace('/("(?:[^"\\\\]++|\\\\.)*+"@)|"(?:[^"\\\\]++|\\\\.)*+"/s', '$1', $recipients) ?? $recipients;

    return array_map(static fn(string $entry): string => str_ends_with($entry, '>') ? trim((string) strrchr($entry, '<'), '<> ') : $entry, $this->stringSplitCommaSeparated($unquoted));
  }

  /**
   * Get the first collected email by exact or partial subject.
   *
   * @param string $subject
   *   The subject, or the part of it to look for.
   * @param bool $is_partial
   *   Whether to search for a partial subject.
   *
   * @return array<string, mixed>
   *   The email message.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no collected email matches.
   */
  public function emailGetMessageBySubject(string $subject, bool $is_partial = FALSE): array {
    $message = $this->emailFindMessageBySubject($subject, $is_partial);

    if ($message === NULL) {
      throw new ExpectationException(sprintf('Unable to find an email with the subject%s "%s" retrieved from test email collector.', $is_partial ? ' containing' : '', $subject), $this->getSession()->getDriver());
    }

    return $message;
  }

  /**
   * Find the first collected email by exact or partial subject.
   *
   * An exact search compares the whole subject, and a partial search matches
   * a substring of it. Both are case-sensitive.
   *
   * @param string $subject
   *   The subject, or the part of it to look for.
   * @param bool $is_partial
   *   Whether to search for a partial subject.
   *
   * @return array<string, mixed>|null
   *   The email message, or NULL when no collected email matches.
   */
  public function emailFindMessageBySubject(string $subject, bool $is_partial = FALSE): ?array {
    foreach ($this->emailGetCollectedMessages() as $message) {
      $message_subject = (string) ($message['subject'] ?? '');

      if ($is_partial ? str_contains($message_subject, $subject) : $message_subject === $subject) {
        return $message;
      }
    }

    return NULL;
  }

  /**
   * Get the collected emails sent to an address.
   *
   * @param string $address
   *   The email address, matched against the "to" recipients only.
   *
   * @return array<int|string, array<string, mixed>>
   *   The email messages, keyed as collected.
   */
  public function emailGetMessagesToAddress(string $address): array {
    return array_filter($this->emailGetCollectedMessages(), fn(array $message): bool => $this->emailFindRecipientField($message, $address) === 'to');
  }

  /**
   * Get the collected emails with a subject.
   *
   * @param string $subject
   *   The whole subject, compared case-sensitively.
   *
   * @return array<int|string, array<string, mixed>>
   *   The email messages, keyed as collected.
   */
  public function emailGetMessagesWithSubject(string $subject): array {
    return array_filter($this->emailGetCollectedMessages(), fn(array $message): bool => $this->emailGetFieldValue($message, 'subject') === $subject);
  }

  /**
   * Get the collected emails sent to an address with a subject.
   *
   * @param string $address
   *   The email address, matched against the "to" recipients only.
   * @param string $subject
   *   The whole subject, compared case-sensitively.
   *
   * @return array<int|string, array<string, mixed>>
   *   The email messages that match both, keyed as collected.
   */
  public function emailGetMessagesToAddressWithSubject(string $address, string $subject): array {
    return array_intersect_key($this->emailGetMessagesToAddress($address), $this->emailGetMessagesWithSubject($subject));
  }

  /**
   * Find the first link in a collected email whose URL contains a value.
   *
   * @param string $partial_url
   *   The part of the URL to look for.
   *
   * @return string|null
   *   The link, or NULL when no collected email holds such a link.
   */
  public function emailFindLinkContaining(string $partial_url): ?string {
    foreach ($this->emailGetCollectedMessages() as $message) {
      $body = $message['params']['body'] ?? NULL;

      // A handler that stores a structure in 'params.body' leaves the rendered
      // text in 'body', so 'body' is read in that case.
      if (!is_string($body)) {
        $body = $message['body'] ?? '';
      }

      if (!is_string($body)) {
        continue;
      }

      foreach (static::emailExtractLinks($body) as $link) {
        if (str_contains($link, $partial_url)) {
          return $link;
        }
      }
    }

    return NULL;
  }

  /**
   * Extract all links from provided string.
   *
   * @param string $string
   *   String to extract links from.
   *
   * @return array<int, string>
   *   Array of extracted links.
   */
  public static function emailExtractLinks(string $string): array {
    $pattern = '(?xi)\b((?:https?://|www\d{0,3}[.]|[a-z0-9.\-]+[.][a-z]{2,4}/)(?:[^\s()<>]+|\(([^\s()<>]+|(\([^\s()<>]+\)))*\))+(?:\(([^\s()<>]+|(\([^\s()<>]+\)))*\)|[^\s`!()\[\]{};:\'".,<>?«»“”‘’]))';
    $string = preg_replace_callback(sprintf('#%s#i', $pattern), static fn(array $matches): string => preg_match('!^https?://!i', $matches[0]) ? $matches[0] : 'http://' . $matches[0], $string);

    preg_match_all(sprintf('#%s#i', $pattern), (string) $string, $matches);

    return empty($matches[0]) ? [] : $matches[0];
  }

  /**
   * Assert that a collected email was sent to an address.
   *
   * @param string $address
   *   The email address, matched against the "to" recipients only.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no collected email was sent to the address.
   */
  protected function emailAssertMessageExistsToAddress(string $address): void {
    if ($this->emailGetMessagesToAddress($address) === []) {
      throw new ExpectationException(sprintf('Unable to find an email that should be sent to "%s" retrieved from test email collector.', $address), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a collected email was sent to an address with a subject.
   *
   * @param string $address
   *   The email address, matched against the "to" recipients only.
   * @param string $subject
   *   The whole subject, compared case-sensitively.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no collected email matches both.
   */
  protected function emailAssertMessageExistsToAddressWithSubject(string $address, string $subject): void {
    if ($this->emailGetMessagesToAddressWithSubject($address, $subject) === []) {
      throw new ExpectationException(sprintf('Unable to find an email with the subject "%s" sent to the address "%s" retrieved from test email collector.', $subject, $address), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a collected email was sent to an address with a body.
   *
   * @param string $address
   *   The email address, matched against the "to" recipients only.
   * @param \Behat\Gherkin\Node\PyStringNode $string
   *   The body, or the part of it to look for.
   * @param bool $is_exact
   *   Whether to compare the whole body rather than search in it.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no collected email matches both.
   */
  protected function emailAssertMessageExistsToAddressWithBody(string $address, PyStringNode $string, bool $is_exact): void {
    $this->emailAssertMessageExistsToAddress($address);

    if ($this->emailFilterMessagesByFieldValue($this->emailGetMessagesToAddress($address), 'body', $string, $is_exact) === []) {
      throw new ExpectationException(sprintf('Unable to find an email sent to the address "%s" where the field "body" should %s "%s" retrieved from test email collector.', $address, $is_exact ? 'be' : 'contain text', $string), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that no collected email names an address as a recipient.
   *
   * @param string $address
   *   The email address.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When a collected email names the address as a "to", "cc" or "bcc"
   *   recipient.
   */
  protected function emailAssertMessageNotExistsToAddress(string $address): void {
    $verbs = ['to' => 'sent', 'cc' => "cc'ed", 'bcc' => "bcc'ed"];

    foreach ($this->emailGetCollectedMessages() as $message) {
      $field = $this->emailFindRecipientField($message, $address);

      if ($field !== NULL) {
        throw new ExpectationException(sprintf('An email was %s to "%s" retrieved from test email collector, but it should not have been.', $verbs[$field], $address), $this->getSession()->getDriver());
      }
    }
  }

  /**
   * Assert that no collected email names an address and has a body.
   *
   * @param string $address
   *   The email address, matched against the "to", "cc" and "bcc" recipients.
   * @param \Behat\Gherkin\Node\PyStringNode $string
   *   The body, or the part of it to look for.
   * @param bool $is_exact
   *   Whether to compare the whole body rather than search in it.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When a collected email matches both.
   */
  protected function emailAssertMessageNotExistsToAddressWithBody(string $address, PyStringNode $string, bool $is_exact): void {
    $messages = array_filter($this->emailGetCollectedMessages(), fn(array $message): bool => $this->emailFindRecipientField($message, $address) !== NULL);

    if ($this->emailFilterMessagesByFieldValue($messages, 'body', $string, $is_exact) !== []) {
      throw new ExpectationException(sprintf('Found an email sent to the address "%s" where the field "body" %s "%s" retrieved from test email collector, but it should not%s.', $address, $is_exact ? 'is' : 'contains text', $string, $is_exact ? ' be' : ''), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a collected email has a header matching a value.
   *
   * @param string $header
   *   The header name.
   * @param \Behat\Gherkin\Node\PyStringNode $string
   *   The value to search for.
   * @param bool $is_exact
   *   Whether to compare the whole header rather than search in it.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no collected email has the header matching the value.
   */
  protected function emailAssertMessageExistsWithHeaderValue(string $header, PyStringNode $string, bool $is_exact): void {
    foreach ($this->emailGetCollectedMessages() as $message) {
      if ($this->emailValueMatches((string) ($message['headers'][$header] ?? ''), (string) $string, $is_exact)) {
        return;
      }
    }

    throw new ExpectationException(sprintf('Unable to find an email where the header "%s" should %s "%s" retrieved from test email collector.', $header, $is_exact ? 'be' : 'contain text', $string), $this->getSession()->getDriver());
  }

  /**
   * Assert that a collected email has a field matching a value.
   *
   * @param string $field
   *   The field to search in.
   * @param \Behat\Gherkin\Node\PyStringNode $string
   *   The value to search for.
   * @param bool $is_exact
   *   Whether to compare the whole field rather than search in it.
   *
   * @throws \RuntimeException
   *   When the field is not an email field.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When no collected email has the field matching the value.
   */
  protected function emailAssertMessageExistsWithFieldValue(string $field, PyStringNode $string, bool $is_exact): void {
    if ($this->emailFindMessage($field, $string, $is_exact) === NULL) {
      throw new ExpectationException(sprintf('Unable to find an email where the field "%s" should %s "%s" retrieved from test email collector.', $field, $is_exact ? 'be' : 'contain text', $string), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that no collected email has a field matching a value.
   *
   * @param string $field
   *   The field to search in.
   * @param \Behat\Gherkin\Node\PyStringNode $string
   *   The value to search for.
   * @param bool $is_exact
   *   Whether to compare the whole field rather than search in it.
   *
   * @throws \RuntimeException
   *   When the field is not an email field.
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When a collected email has the field matching the value.
   */
  protected function emailAssertMessageNotExistsWithFieldValue(string $field, PyStringNode $string, bool $is_exact): void {
    if ($this->emailFindMessage($field, $string, $is_exact) !== NULL) {
      throw new ExpectationException(sprintf('Found an email where the field "%s" %s "%s" retrieved from test email collector, but it should not%s.', $field, $is_exact ? 'is' : 'contains text', $string, $is_exact ? ' be' : ''), $this->getSession()->getDriver());
    }
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function emailConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: 'If `TRUE`, points the mail system of an `@email` scenario at a test collector, empties the collector and restores the mail system afterwards. If `FALSE`, the tag does nothing, and a collector the email steps switch on stays on after the scenario.'),
    ];
  }

  /**
   * Declares the prerequisites this trait asserts.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Prerequisite\Prerequisite>
   *   The prerequisites this trait declares.
   */
  protected function emailPrerequisites(): array {
    return [
      Prerequisite::capability(MailCapabilityInterface::class),
    ];
  }

}
