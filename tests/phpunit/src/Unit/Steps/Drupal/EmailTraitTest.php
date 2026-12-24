<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use Behat\Gherkin\Node\PyStringNode;
use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Steps\Drupal\EmailTrait;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests for EmailTrait.
 */
#[CoversTrait(EmailTrait::class)]
class EmailTraitTest extends UnitTestCase {

  /**
   * Collected messages the subject lookups and the subject steps read.
   */
  protected const MESSAGES = [
    ['subject' => 'Account Verification', 'params' => ['body' => 'Verify at http://example.com/verify']],
    ['subject' => 'Your Account Verification code', 'params' => ['body' => 'Codes: http://example.com/code/1 http://example.com/code/2']],
    ['subject' => 'Welcome', 'params' => ['body' => 'Welcome aboard.']],
    ['subject' => 'Monthly report', 'params' => ['body' => 'See attached.', 'attachments' => [['filename' => 'report.pdf'], ['content' => 'An entry without a file name']]]],
  ];

  /**
   * Collected messages that each match only a part of a combined condition.
   */
  protected const RECIPIENT_MESSAGES = [
    ['to' => 'jane@example.com', 'subject' => 'Your order', 'body' => "Thank you for your order\n", 'headers' => ['Cc' => 'copy@example.com, second@example.com'], 'params' => []],
    ['to' => 'bob@example.com,jane@example.com', 'subject' => 'Your order', 'body' => "Your receipt\r\nTotal:  5\r\n", 'headers' => ['bcc' => 'hidden@example.com'], 'params' => ['attachments' => [['filename' => 'invoice.pdf']]]],
    ['to' => 'bob@example.com', 'subject' => 'Password reset', 'body' => "Reset your password\n", 'headers' => [], 'params' => ['attachments' => [['filename' => 'help.pdf']]]],
  ];

  #[DataProvider('dataProviderExtractLinks')]
  public function testExtractLinks(string $input, array $expected): void {
    $result = EmailTraitTestImplementation::emailExtractLinks($input);
    $this->assertSame($expected, $result);
  }

  public static function dataProviderExtractLinks(): array {
    return [
      'single link' => [
        'Please visit http://example.com for more information.',
        ['http://example.com'],
      ],
      'multiple links' => [
        'Please visit http://example.com or http://example.org for more information.',
        ['http://example.com', 'http://example.org'],
      ],
      'www link without protocol' => [
        'Please visit www.example.com for more information.',
        ['http://www.example.com'],
      ],
      'link with path' => [
        'Please visit http://example.com/page/123 for more information.',
        ['http://example.com/page/123'],
      ],
      'link with query parameters' => [
        'Please visit http://example.com/?param=value&another=123 for more information.',
        ['http://example.com/?param=value&another=123'],
      ],
      'link with hash' => [
        'Please visit http://example.com/#section for more information.',
        ['http://example.com/#section'],
      ],
      'link with parentheses' => [
        'Please visit (http://example.com) for more information.',
        ['http://example.com'],
      ],
      'no links' => [
        'This text does not contain any links.',
        [],
      ],
      'link with special characters' => [
        'Check this link: http://example.com/path/with-dash_underscore+plus~tilde?q=search&x=y#fragment',
        ['http://example.com/path/with-dash_underscore+plus~tilde?q=search&x=y#fragment'],
      ],
      'malformed link missing protocol' => [
        'This is a malformed link: example.com/page',
        ['http://example.com/page'],
      ],
      'links in HTML context' => [
        '<p>Visit our <a href="http://example.com">website</a> for more information.</p>',
        ['http://example.com'],
      ],
      'links in markdown context' => [
        'Visit our [website](http://example.com) or click on https://example.org directly.',
        ['http://example.com', 'https://example.org'],
      ],
    ];
  }

  public function testTeardownSkipsScenarioThatEnabledNothing(): void {
    $this->expectNotToPerformAssertions();

    // The context holds no backend registry, so resolving a backend would
    // throw.
    (new EmailTraitTestImplementation())->emailAfterScenario($this->createAfterScenarioScope(['email']));
  }

  /**
   * Tests which tags make the setup hook enable the collector.
   *
   * @param list<string> $scenario_tags
   *   Tags declared on the scenario.
   * @param list<string> $feature_tags
   *   Tags declared on the feature.
   * @param list<string>|null $expected_types
   *   The handler types the collector is expected to be enabled with, or NULL
   *   when it is expected to stay off.
   */
  #[DataProvider('dataProviderSetupHookEnablesCollector')]
  public function testSetupHookEnablesCollector(array $scenario_tags, array $feature_tags, ?array $expected_types): void {
    $drupal = $this->createMock(DrupalBackendInterface::class);
    $drupal->expects($expected_types === NULL ? $this->never() : $this->once())->method('bootstrap');

    $registry = new BackendRegistry(['drupal' => $drupal]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);

    $context = new EmailTraitTestImplementation();
    $context->setBackendRegistry($registry);

    $context->emailBeforeScenario($this->createBeforeScenarioScope($scenario_tags, $feature_tags));

    $this->assertSame($expected_types, $context->enabledHandlerTypes);
  }

  public static function dataProviderSetupHookEnablesCollector(): \Iterator {
    yield 'no tag' => [[], [], NULL];
    yield 'another tag' => [['javascript'], [], NULL];
    yield 'a tag naming no handler type' => [['email:'], [], NULL];
    yield 'the bare tag' => [['email'], [], []];
    yield 'a handler type alone' => [['email:contact'], [], ['contact']];
    yield 'a handler type beside the bare tag' => [['email', 'email:contact'], [], ['contact']];
    yield 'several handler types' => [['email:contact', 'email:user'], [], ['contact', 'user']];
    yield 'a handler type on the feature' => [[], ['email:contact'], ['contact']];
    yield 'handler types on both lines' => [['email:user'], ['email:contact'], ['contact', 'user']];
    yield 'a handler type in a skipped scenario' => [['email:contact', 'behat-steps-skip:EmailTrait'], [], NULL];
  }

  #[DataProvider('dataProviderFindMessageBySubject')]
  public function testFindMessageBySubject(array $messages, string $subject, bool $is_partial, ?int $expected): void {
    $message = $this->createContext($messages)->emailFindMessageBySubject($subject, $is_partial);

    $this->assertSame($expected === NULL ? NULL : $messages[$expected], $message);
  }

  public static function dataProviderFindMessageBySubject(): \Iterator {
    yield 'whole subject' => [static::MESSAGES, 'Account Verification', FALSE, 0];
    yield 'whole subject of a later email' => [static::MESSAGES, 'Your Account Verification code', FALSE, 1];
    yield 'part of a subject' => [static::MESSAGES, 'Verification', FALSE, NULL];
    yield 'whole subject in another case' => [static::MESSAGES, 'account verification', FALSE, NULL];
    yield 'whole subject with collapsed whitespace' => [[['subject' => 'Account  Verification']], 'Account Verification', FALSE, NULL];
    yield 'whole subject with surrounding whitespace' => [[['subject' => ' Account Verification ']], 'Account Verification', FALSE, NULL];
    yield 'partial, part of a subject' => [static::MESSAGES, 'Verification', TRUE, 0];
    yield 'partial, part only a later email has' => [static::MESSAGES, 'code', TRUE, 1];
    yield 'partial, whole subject' => [static::MESSAGES, 'Welcome', TRUE, 2];
    yield 'partial, part in another case' => [static::MESSAGES, 'verification', TRUE, NULL];
    yield 'no collected emails' => [[], 'Account Verification', FALSE, NULL];
    yield 'email without a subject' => [[['params' => ['body' => 'No subject']]], 'Account Verification', TRUE, NULL];
    yield 'subject held as markup' => [[['subject' => static::createStringable('Account Verification')]], 'Account Verification', FALSE, 0];
  }

  public function testGetMessageBySubject(): void {
    $this->assertSame(static::MESSAGES[1], $this->createContext(static::MESSAGES)->emailGetMessageBySubject('code', TRUE));
  }

  #[DataProvider('dataProviderGetMessageBySubjectFails')]
  public function testGetMessageBySubjectFails(string $subject, bool $is_partial, string $expected_message): void {
    $context = $this->createContext(static::MESSAGES);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage($expected_message);

    $context->emailGetMessageBySubject($subject, $is_partial);
  }

  public static function dataProviderGetMessageBySubjectFails(): \Iterator {
    yield 'whole subject' => ['Verification', FALSE, 'Unable to find an email with the subject "Verification" retrieved from test email collector.'];
    yield 'part of a subject' => ['verification', TRUE, 'Unable to find an email with the subject containing "verification" retrieved from test email collector.'];
  }

  #[DataProvider('dataProviderFollowLinkWithIndexBySubject')]
  public function testFollowLinkWithIndexBySubject(string $method, string $index, string $subject, string $expected_url): void {
    $session = $this->createSession();
    $session->expects($this->once())->method('visit')->with($expected_url);

    $this->createContext(static::MESSAGES, $session)->{$method}($index, $subject);
  }

  public static function dataProviderFollowLinkWithIndexBySubject(): \Iterator {
    yield 'whole subject' => ['emailFollowLinkWithIndexWithSubject', '1', 'Account Verification', 'http://example.com/verify'];
    yield 'whole subject of a later email' => ['emailFollowLinkWithIndexWithSubject', '2', 'Your Account Verification code', 'http://example.com/code/2'];
    yield 'part of a subject' => ['emailFollowLinkWithIndexWithSubjectContaining', '1', 'Verification', 'http://example.com/verify'];
    yield 'part only a later email has' => ['emailFollowLinkWithIndexWithSubjectContaining', '2', 'code', 'http://example.com/code/2'];
  }

  /**
   * Tests that each link step rejects a link to a host that is not allowed.
   *
   * @param string $method
   *   The step method.
   * @param array<int, string> $arguments
   *   The step arguments.
   */
  #[DataProvider('dataProviderFollowLinkFailsOnHostThatIsNotAllowed')]
  public function testFollowLinkFailsOnHostThatIsNotAllowed(string $method, array $arguments): void {
    $session = $this->createSession();
    $session->expects($this->never())->method('visit');

    $context = $this->createContext(static::MESSAGES, $session);
    $context->setMinkParameters(['base_url' => 'http://localhost']);
    $context->setParameters(['allowed_hosts' => []]);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The host "example.com" is not allowed. Add it to the "allowed_hosts" option to visit it.');

    $context->{$method}(...$arguments);
  }

  public static function dataProviderFollowLinkFailsOnHostThatIsNotAllowed(): \Iterator {
    yield 'whole subject' => ['emailFollowLinkWithIndexWithSubject', ['1', 'Account Verification']];
    yield 'part of a subject' => ['emailFollowLinkWithIndexWithSubjectContaining', ['1', 'Verification']];
    yield 'part of a URL' => ['emailFollowLinkWithUrlContaining', ['example.com/code']];
  }

  #[DataProvider('dataProviderFollowLinkWithIndexBySubjectFails')]
  public function testFollowLinkWithIndexBySubjectFails(string $method, string $index, string $subject, string $expected_message): void {
    $session = $this->createSession();
    $session->expects($this->never())->method('visit');
    $context = $this->createContext(static::MESSAGES, $session);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage($expected_message);

    $context->{$method}($index, $subject);
  }

  public static function dataProviderFollowLinkWithIndexBySubjectFails(): \Iterator {
    yield 'part of a subject' => ['emailFollowLinkWithIndexWithSubject', '1', 'Verification', 'Unable to find an email with the subject "Verification" retrieved from test email collector.'];
    yield 'part in another case' => ['emailFollowLinkWithIndexWithSubjectContaining', '1', 'verification', 'Unable to find an email with the subject containing "verification" retrieved from test email collector.'];
    yield 'no links' => ['emailFollowLinkWithIndexWithSubject', '1', 'Welcome', 'No links were found in the email with subject "Welcome".'];
    yield 'no links, part of a subject' => ['emailFollowLinkWithIndexWithSubjectContaining', '1', 'Welc', 'No links were found in the email with subject containing "Welc".'];
    yield 'index past the last link' => ['emailFollowLinkWithIndexWithSubject', '3', 'Your Account Verification code', 'The link with the index 3 was not found among 2 links.'];
  }

  #[DataProvider('dataProviderAssertMessageContainsAttachmentBySubject')]
  public function testAssertMessageContainsAttachmentBySubject(string $method, string $filename, string $subject): void {
    $this->expectNotToPerformAssertions();

    $this->createContext(static::MESSAGES)->{$method}($filename, $subject);
  }

  public static function dataProviderAssertMessageContainsAttachmentBySubject(): \Iterator {
    yield 'whole subject' => ['emailAssertMessageContainsAttachmentWithSubject', 'report.pdf', 'Monthly report'];
    yield 'part of a subject' => ['emailAssertMessageContainsAttachmentWithSubjectContaining', 'report.pdf', 'Monthly'];
  }

  #[DataProvider('dataProviderAssertMessageContainsAttachmentBySubjectFails')]
  public function testAssertMessageContainsAttachmentBySubjectFails(string $method, string $filename, string $subject, string $expected_message): void {
    $context = $this->createContext(static::MESSAGES);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage($expected_message);

    $context->{$method}($filename, $subject);
  }

  public static function dataProviderAssertMessageContainsAttachmentBySubjectFails(): \Iterator {
    yield 'part of a subject' => ['emailAssertMessageContainsAttachmentWithSubject', 'report.pdf', 'Monthly', 'Unable to find an email with the subject "Monthly" retrieved from test email collector.'];
    yield 'part in another case' => ['emailAssertMessageContainsAttachmentWithSubjectContaining', 'report.pdf', 'monthly', 'Unable to find an email with the subject containing "monthly" retrieved from test email collector.'];
    yield 'email without attachments' => ['emailAssertMessageContainsAttachmentWithSubject', 'report.pdf', 'Welcome', 'The file "report.pdf" is not attached to the email with subject "Welcome".'];
    yield 'email with other attachments' => ['emailAssertMessageContainsAttachmentWithSubject', 'summary.pdf', 'Monthly report', 'The file "summary.pdf" is not attached to the email with subject "Monthly report".'];
    yield 'email with other attachments, part of a subject' => ['emailAssertMessageContainsAttachmentWithSubjectContaining', 'summary.pdf', 'report', 'The file "summary.pdf" is not attached to the email with subject containing "report".'];
  }

  #[DataProvider('dataProviderAssertMessageMatchesOneEmail')]
  public function testAssertMessageMatchesOneEmail(string $method, array $arguments, ?string $expected_message): void {
    $context = $this->createContext(static::RECIPIENT_MESSAGES);

    if ($expected_message === NULL) {
      $this->expectNotToPerformAssertions();
    }
    else {
      $this->expectException(ExpectationException::class);
      $this->expectExceptionMessage($expected_message);
    }

    $context->{$method}(...$arguments);
  }

  public static function dataProviderAssertMessageMatchesOneEmail(): \Iterator {
    $content = 'emailAssertMessageSentToAddressWithContent';
    yield 'content, same email' => [$content, ['jane@example.com', static::createPyString('Thank you for your order')], NULL];
    yield 'content, a later email to the address' => [$content, ['jane@example.com', static::createPyString("Your receipt\nTotal:  5")], NULL];
    yield 'content, whitespace inside differs' => [$content, ['jane@example.com', static::createPyString("Your receipt\nTotal: 5")], 'Unable to find an email sent to the address "jane@example.com" where the field "body" should be "Your receipt'];
    yield 'content, part of the body' => [$content, ['jane@example.com', static::createPyString('Thank you')], 'Unable to find an email sent to the address "jane@example.com" where the field "body" should be "Thank you" retrieved from test email collector.'];
    yield 'content, another email' => [$content, ['jane@example.com', static::createPyString('Reset your password')], 'Unable to find an email sent to the address "jane@example.com" where the field "body" should be "Reset your password" retrieved from test email collector.'];
    yield 'content, no email to the address' => [$content, ['eve@example.com', static::createPyString('Reset your password')], 'Unable to find an email that should be sent to "eve@example.com" retrieved from test email collector.'];

    $containing = 'emailAssertMessageSentToAddressWithContentContaining';
    yield 'containing, same email' => [$containing, ['jane@example.com', static::createPyString('Total: 5')], NULL];
    yield 'containing, another email' => [$containing, ['jane@example.com', static::createPyString('password')], 'Unable to find an email sent to the address "jane@example.com" where the field "body" should contain text "password" retrieved from test email collector.'];

    $not_containing = 'emailAssertMessageSentToAddressNotContains';
    yield 'not containing, text in another email' => [$not_containing, ['jane@example.com', static::createPyString('password')], NULL];
    yield 'not containing, text in 1 of 2 emails to the address' => [$not_containing, ['jane@example.com', static::createPyString('receipt')], NULL];
    yield 'not containing, text in another case in 1 of the emails' => [$not_containing, ['jane@example.com', static::createPyString('you')], NULL];
    yield 'not containing, letters every email to the address has' => [$not_containing, ['jane@example.com', static::createPyString('r')], 'Unable to find an email sent to the address "jane@example.com" where the field "body" should not contain text "r" retrieved from test email collector.'];
    yield 'not containing, no email to the address' => [$not_containing, ['eve@example.com', static::createPyString('password')], 'Unable to find an email that should be sent to "eve@example.com" retrieved from test email collector.'];

    $no_content = 'emailAssertMessageNotSentToAddressWithContent';
    yield 'no content, content in another email' => [$no_content, ['jane@example.com', static::createPyString('Reset your password')], NULL];
    yield 'no content, part of the body' => [$no_content, ['jane@example.com', static::createPyString('Thank you')], NULL];
    yield 'no content, same email' => [$no_content, ['bob@example.com', static::createPyString('Reset your password')], 'Found an email sent to the address "bob@example.com" where the field "body" is "Reset your password" retrieved from test email collector, but it should not be.'];

    $no_containing = 'emailAssertMessageNotSentToAddressWithContentContaining';
    yield 'no containing, text in another email' => [$no_containing, ['jane@example.com', static::createPyString('password')], NULL];
    yield 'no containing, same email' => [$no_containing, ['bob@example.com', static::createPyString('password')], 'Found an email sent to the address "bob@example.com" where the field "body" contains text "password" retrieved from test email collector, but it should not.'];
    yield 'no containing, cc recipient' => [$no_containing, ['second@example.com', static::createPyString('order')], 'Found an email sent to the address "second@example.com"'];
    yield 'no containing, cc recipient of another email' => [$no_containing, ['second@example.com', static::createPyString('password')], NULL];
    yield 'no containing, bcc recipient' => [$no_containing, ['hidden@example.com', static::createPyString('receipt')], 'Found an email sent to the address "hidden@example.com"'];

    $subject = 'emailAssertMessageSentToAddressWithSubject';
    yield 'subject, same email' => [$subject, ['Your order', 'jane@example.com'], NULL];
    yield 'subject, part of it' => [$subject, ['order', 'jane@example.com'], 'Unable to find an email with the subject "order" sent to the address "jane@example.com" retrieved from test email collector.'];
    yield 'subject, another email' => [$subject, ['Password reset', 'jane@example.com'], 'Unable to find an email with the subject "Password reset" sent to the address "jane@example.com" retrieved from test email collector.'];

    $attachment = 'emailAssertMessageContainsAttachmentToAddressWithSubject';
    yield 'attachment, a later email that matches' => [$attachment, ['invoice.pdf', 'jane@example.com', 'Your order'], NULL];
    yield 'attachment, another email' => [$attachment, ['help.pdf', 'jane@example.com', 'Your order'], 'The file "help.pdf" is not attached to the email with the subject "Your order" sent to the address "jane@example.com".'];
    yield 'attachment, no email matches' => [$attachment, ['help.pdf', 'jane@example.com', 'Password reset'], 'Unable to find an email with the subject "Password reset" sent to the address "jane@example.com" retrieved from test email collector.'];
  }

  #[DataProvider('dataProviderFindMessage')]
  public function testFindMessage(string $field, string $value, bool $is_exact, ?int $expected): void {
    $message = $this->createContext(static::RECIPIENT_MESSAGES)->emailFindMessage($field, static::createPyString($value), $is_exact);

    $this->assertSame($expected === NULL ? NULL : static::RECIPIENT_MESSAGES[$expected], $message);
  }

  public static function dataProviderFindMessage(): \Iterator {
    yield 'exact, whole subject' => ['subject', 'Password reset', TRUE, 2];
    yield 'exact, part of a subject' => ['subject', 'Password', TRUE, NULL];
    yield 'exact, whitespace around the value' => ['subject', ' Password reset ', TRUE, 2];
    yield 'exact, line breaks' => ['body', "Your receipt\nTotal:  5", TRUE, 1];
    yield 'partial, collapsed whitespace' => ['body', 'receipt Total: 5', FALSE, 1];
    yield 'partial, cc header' => ['cc', 'copy@example.com', FALSE, 0];
    yield 'exact, part of the cc header' => ['cc', 'copy@example.com', TRUE, NULL];
    yield 'exact, bcc header in lower case' => ['bcc', 'hidden@example.com', TRUE, 1];
    yield 'field no email has' => ['from', 'site@example.com', FALSE, NULL];
  }

  public function testFieldIgnoresTopLevelCopyRecipients(): void {
    $context = $this->createContext([['cc' => 'ignored@example.com', 'headers' => ['Cc' => 'copy@example.com']]]);

    $this->assertNull($context->emailFindMessage('cc', static::createPyString('ignored@example.com')));
  }

  #[DataProvider('dataProviderNotSentToAddressReadsEveryRecipientForm')]
  public function testNotSentToAddressReadsEveryRecipientForm(array $message, string $address, bool $expect_exception): void {
    $context = $this->createContext([$message + ['body' => 'Secret text']]);

    if ($expect_exception) {
      $this->expectException(ExpectationException::class);
      $this->expectExceptionMessage(sprintf('Found an email sent to the address "%s" where the field "body" contains text "Secret" retrieved from test email collector, but it should not.', $address));
    }
    else {
      $this->expectNotToPerformAssertions();
    }

    $context->emailAssertMessageNotSentToAddressWithContentContaining($address, static::createPyString('Secret'));
  }

  public static function dataProviderNotSentToAddressReadsEveryRecipientForm(): \Iterator {
    yield 'bare address' => [['to' => 'jane@example.com'], 'jane@example.com', TRUE];
    yield 'display name' => [['to' => 'Jane Doe <jane@example.com>'], 'jane@example.com', TRUE];
    yield 'display name, recipient as written' => [['to' => 'Jane Doe <jane@example.com>'], 'Jane Doe <jane@example.com>', TRUE];
    yield 'display name in cc' => [['headers' => ['Cc' => 'Copy Person <copy@example.com>']], 'copy@example.com', TRUE];
    yield 'quoted display name with a comma in bcc' => [['headers' => ['Bcc' => 'first@example.com, "Doe, Jane" <jane@example.com>']], 'jane@example.com', TRUE];
    yield 'address after a quoted display name' => [['to' => '"Doe, Jane" <jane@example.com>, bob@example.com'], 'bob@example.com', TRUE];
    yield 'several display names' => [['to' => 'Jane <jane@example.com>, Bob <bob@example.com>'], 'bob@example.com', TRUE];
    yield 'address before an escaped quote' => [['to' => 'jane@example.com, "A \" B" <bob@example.com>'], 'jane@example.com', TRUE];
    yield 'address before an unpaired quote' => [['to' => 'jane@example.com, A " B <bob@example.com>'], 'jane@example.com', TRUE];
    yield 'address after many quoted display names' => [['to' => str_repeat('"Doe, John" <john@example.com>, ', 20000) . 'jane@example.com'], 'jane@example.com', TRUE];
    yield 'address inside a quoted display name' => [['to' => '"A, jane@example.com, B" <bob@example.com>'], 'jane@example.com', FALSE];
    yield 'quoted local part' => [['to' => '"jane"@example.com, "Doe, Bob" <bob@example.com>'], '"jane"@example.com', TRUE];
    yield 'address after a quoted local part and a display name' => [['to' => '"jane"@example.com, "Doe, Bob" <bob@example.com>'], 'bob@example.com', TRUE];
    yield 'another quoted local part' => [['to' => '"jane"@example.com'], '"bob"@example.com', FALSE];
    yield 'part of an address' => [['to' => 'Jane <mary-jane@example.com>'], 'jane@example.com', FALSE];
    yield 'address used as a display name' => [['to' => '"jane@example.com" <bob@example.com>'], 'jane@example.com', FALSE];
    yield 'no recipients' => [[], 'jane@example.com', FALSE];
  }

  public function testNotSentNamesOnlyTheRecipientAndTheSubject(): void {
    $context = $this->createContext([
      ['to' => 'jane@example.com', 'subject' => 'Password reset', 'body' => 'http://example.com/user/reset/1/2/hash', 'params' => ['token' => 't1']],
      ['to' => 'joe@example.com', 'subject' => 'Welcome', 'body' => 'Hello'],
    ]);

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessageMatches('/^An email was sent, but it should not have been:\R- To "jane@example\.com" with the subject "Password reset"\R- To "joe@example\.com" with the subject "Welcome"$/');

    $context->emailAssertMessageNotSent();
  }

  public function testGetMessagesToAddressWithSubject(): void {
    $context = $this->createContext(static::RECIPIENT_MESSAGES);

    $this->assertSame([1 => static::RECIPIENT_MESSAGES[1]], $context->emailGetMessagesToAddressWithSubject('bob@example.com', 'Your order'));
    $this->assertSame([], $context->emailGetMessagesToAddressWithSubject('jane@example.com', 'Password reset'));
  }

  public function testCollectorIsEnabledFollowsTheScenario(): void {
    $context = $this->createCollectorContext();

    $this->assertFalse($context->emailCollectorIsEnabled());

    $context->emailEnableCollector();

    $this->assertTrue($context->emailCollectorIsEnabled());
    $this->assertFalse($context->emailCollectorIsEnabled('contact'));

    $context->emailDisableCollector();

    $this->assertFalse($context->emailCollectorIsEnabled());
  }

  /**
   * Tests which handler types the collector reports after the setup hook.
   *
   * @param list<string> $scenario_tags
   *   Tags declared on the scenario.
   * @param string|null $type
   *   The handler type asked about, or NULL for any handler type.
   * @param bool $expected
   *   Whether the collector is expected to report the handler type enabled.
   */
  #[DataProvider('dataProviderCollectorIsEnabledForTheHandlerTypesTheTagsName')]
  public function testCollectorIsEnabledForTheHandlerTypesTheTagsName(array $scenario_tags, ?string $type, bool $expected): void {
    $context = $this->createCollectorContext();

    $context->emailBeforeScenario($this->createBeforeScenarioScope($scenario_tags, []));

    $this->assertSame($expected, $context->emailCollectorIsEnabled($type));
  }

  public static function dataProviderCollectorIsEnabledForTheHandlerTypesTheTagsName(): \Iterator {
    yield 'no tag, any type' => [[], NULL, FALSE];
    yield 'no tag, the default type' => [[], 'default', FALSE];
    yield 'the bare tag, any type' => [['email'], NULL, TRUE];
    yield 'the bare tag, the default type' => [['email'], 'default', TRUE];
    yield 'the bare tag, another type' => [['email'], 'contact', FALSE];
    yield 'a handler type alone, any type' => [['email:contact'], NULL, TRUE];
    yield 'a handler type alone, that type' => [['email:contact'], 'contact', TRUE];
    yield 'a handler type alone, the default type' => [['email:contact'], 'default', FALSE];
  }

  /**
   * Tests which tags let the queue be cleared.
   *
   * @param list<string> $scenario_tags
   *   Tags declared on the scenario.
   * @param bool $expect_exception
   *   Whether clearing the queue is expected to throw.
   */
  #[DataProvider('dataProviderClearTestQueue')]
  public function testClearTestQueue(array $scenario_tags, bool $expect_exception): void {
    $context = $this->createCollectorContext();

    $context->emailBeforeScenario($this->createBeforeScenarioScope($scenario_tags, []));

    if ($expect_exception) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('Clearing testing email system queue can be done only when email testing system is activated. Add @email or @email:{type} tag or "When the test email system is enabled" step definition to the scenario.');
    }
    else {
      $this->expectNotToPerformAssertions();
    }

    $context->emailClearTestQueue();
  }

  public static function dataProviderClearTestQueue(): \Iterator {
    yield 'no tag' => [[], TRUE];
    yield 'the bare tag' => [['email'], FALSE];
    yield 'a handler type alone' => [['email:contact'], FALSE];
    yield 'several handler types' => [['email:contact', 'email:user'], FALSE];
  }

  /**
   * Builds a context whose mail backend accepts every call.
   */
  protected function createCollectorContext(): EmailTraitCollectorTestImplementation {
    $registry = new BackendRegistry(['drupal' => $this->createStub(DrupalBackendInterface::class)]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);

    $context = new EmailTraitCollectorTestImplementation();
    $context->setBackendRegistry($registry);

    return $context;
  }

  /**
   * Builds a context whose test email collector holds the given messages.
   *
   * @param array<int, array<string, mixed>> $messages
   *   The collected messages.
   * @param \Behat\Mink\Session|null $session
   *   The session the context drives, or NULL for a new one.
   */
  protected function createContext(array $messages, ?Session $session = NULL): EmailTraitTestImplementation {
    $mink = new Mink(['default' => $session ?? $this->createSession()]);
    $mink->setDefaultSessionName('default');

    $context = new EmailTraitTestImplementation();
    $context->setMink($mink);
    $context->collectedMessages = $messages;

    return $context;
  }

  /**
   * Builds a session whose driver an assertion exception can carry.
   */
  protected function createSession(): Session&MockObject {
    $session = $this->createMock(Session::class);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));

    return $session;
  }

  /**
   * Creates the multiline argument a step receives.
   */
  protected static function createPyString(string $value): PyStringNode {
    return new PyStringNode(explode("\n", $value), 1);
  }

  /**
   * Returns an anonymous Stringable that mimics a Drupal TranslatableMarkup.
   */
  protected static function createStringable(string $value): \Stringable {
    return new readonly class($value) {

      public function __construct(protected string $value) {}

      public function __toString(): string {
        return $this->value;
      }

    };
  }

}

/**
 * Test implementation of EmailTrait.
 *
 * Replaces the test email collector with the messages a test supplies.
 * Records the handler types the collector is enabled with instead of
 * switching the site's mail system.
 */
class EmailTraitTestImplementation extends WebRawContext {

  use EmailTrait;

  /**
   * Messages returned in place of the test email collector.
   *
   * @var array<int, array<string, mixed>>
   */
  public array $collectedMessages = [];

  /**
   * The handler types the collector was enabled with, or NULL when it was not.
   *
   * @var array<int, string>|null
   */
  public ?array $enabledHandlerTypes = NULL;

  /**
   * Records the handler types instead of switching the site's mail system.
   */
  public function emailEnableCollector(): void {
    $this->enabledHandlerTypes = $this->emailHandlerTypes;
  }

  /**
   * Returns the messages a test supplied.
   *
   * @return array<int, array<string, mixed>>
   *   The collected messages.
   */
  public function emailGetCollectedMessages(): array {
    return $this->collectedMessages;
  }

}

/**
 * Test implementation of EmailTrait that drives the mail backend as shipped.
 */
class EmailTraitCollectorTestImplementation extends WebRawContext {

  use EmailTrait;

}
