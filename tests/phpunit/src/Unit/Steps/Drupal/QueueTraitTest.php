<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Drupal;

use Behat\Gherkin\Node\TableNode;
use DrevOps\BehatSteps\Backend\BackendInterface;
use DrevOps\BehatSteps\Backend\BlackboxBackendInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\QueueCapabilityInterface;
use DrevOps\BehatSteps\Backend\Exception\UnsupportedBackendActionException;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistry;
use DrevOps\BehatSteps\Steps\Drupal\QueueTrait;
use DrevOps\BehatSteps\Steps\Exception\AssertionException;
use DrevOps\BehatSteps\Tests\Unit\Backend\Fixtures\RecordingQueueBackend;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;

/**
 * Tests the queue steps against the queue capability.
 */
#[CoversTrait(QueueTrait::class)]
class QueueTraitTest extends UnitTestCase {

  public function testAddItemDecodesTheDataAndQueuesIt(): void {
    $backend = new RecordingQueueBackend();

    $this->createContext($backend)->queueAddItem('behat_test', new TableNode([['data', '{"nid":1,"tags":["a"]}']]));

    $this->assertSame([['queueAddItem', ['behat_test', ['nid' => 1, 'tags' => ['a']]]]], $backend->calls);
  }

  /**
   * Tests that a saved value adds no member to the data.
   *
   * @param string $data
   *   The data, with a token naming the value.
   * @param string $value
   *   The saved value.
   * @param mixed $expected
   *   The data expected in the queue, or NULL when it is rejected.
   */
  #[DataProvider('dataProviderSavedValueInData')]
  public function testSavedValueInData(string $data, string $value, mixed $expected): void {
    $backend = new RecordingQueueBackend();
    $context = $this->createContext($backend);
    $context->savedValueSet('value', $value);

    if ($expected === NULL) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('The saved value "%s" would change the shape of the "data" value. Put its token inside a JSON string.', $value));
    }

    $context->queueAddItem('behat_test', new TableNode([['data', $context->savedValueSubstitute($data)]]));

    $this->assertSame([['queueAddItem', ['behat_test', $expected]]], $backend->calls);
  }

  public static function dataProviderSavedValueInData(): \Iterator {
    yield 'text in a string' => ['{"a":"x {{ value }}"}', 'b "c" \\', ['a' => 'x b "c" \\']];
    yield 'quote and members in a string' => ['{"a":"{{ value }}"}', '1","b":"2', ['a' => '1","b":"2']];
    yield 'written text that reads as a placeholder' => ['{"a":"«0» {{ value }}"}', 'b "c"', ['a' => '«0» b "c"']];
    yield 'number' => ['{"a":{{ value }}}', '42', ['a' => 42]];
    yield 'null' => ['{"a":{{ value }}}', 'null', ['a' => NULL]];
    yield 'text at the end of a long string' => ['{"a":"' . str_repeat('x', 100000) . '{{ value }}"}', '","b":"', ['a' => str_repeat('x', 100000) . '","b":"']];
    yield 'object after a long string' => ['{"a":"' . str_repeat('x', 100000) . '","b":{{ value }}}', '{"c":1}', NULL];
    yield 'object' => ['{"a":{{ value }}}', '{"b":1}', NULL];
    yield 'members' => ['{"a":{{ value }}}', '1,"b":2', NULL];
  }

  /**
   * Tests invalid data in which written text could read as a placeholder.
   *
   * @param string $data
   *   The data, with a token naming the value.
   * @param string $expected_error
   *   The JSON error that the failure message names.
   */
  #[DataProvider('dataProviderWrittenTextIsNotReplacedBySavedValue')]
  public function testWrittenTextIsNotReplacedBySavedValue(string $data, string $expected_error): void {
    $backend = new RecordingQueueBackend();
    $context = $this->createContext($backend);
    $context->savedValueSet('value', 'saved');

    try {
      $context->queueAddItem('behat_test', new TableNode([['data', $context->savedValueSubstitute($data)]]));
      $this->fail('Invalid data was queued.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame(sprintf('The "data" value is not valid JSON: %s.', $expected_error), $exception->getMessage());
    }

    $this->assertSame([], $backend->calls);
  }

  public static function dataProviderWrittenTextIsNotReplacedBySavedValue(): \Iterator {
    yield 'control characters' => ["{\"a\":\"\x010\x02\",\"b\":\"{{ value }}\"}", 'Control character error, possibly incorrectly encoded'];
    yield 'parts of a placeholder around a string' => ['["{{ value }}", «"x"0»]', 'Syntax error'];
  }

  public function testAddItemWithoutDataQueuesAnEmptyObject(): void {
    $backend = new RecordingQueueBackend();

    $this->createContext($backend)->queueAddItem('behat_test', new TableNode([['other', 'value']]));

    $this->assertSame([['queueAddItem', ['behat_test', []]]], $backend->calls);
  }

  /**
   * Tests that a data cell the step cannot decode is rejected before queuing.
   *
   * @param \Behat\Gherkin\Node\TableNode $fields
   *   The step's table.
   * @param string $expected_message
   *   The expected exception message.
   */
  #[DataProvider('dataProviderAddItemRejectsInvalidData')]
  public function testAddItemRejectsInvalidData(TableNode $fields, string $expected_message): void {
    $backend = new RecordingQueueBackend();

    try {
      $this->createContext($backend)->queueAddItem('behat_test', $fields);
      $this->fail('Invalid data was queued.');
    }
    catch (\RuntimeException $exception) {
      $this->assertSame($expected_message, $exception->getMessage());
    }

    $this->assertSame([], $backend->calls);
  }

  public static function dataProviderAddItemRejectsInvalidData(): \Iterator {
    yield 'invalid JSON' => [new TableNode([['data', '{"nid":']]), 'The "data" value is not valid JSON: Syntax error.'];
    yield 'more than 1 data value' => [new TableNode([['data', '{"nid":1}', '{"nid":2}']]), 'The "data" value must be a single JSON string.'];
  }

  public function testEmptyDeletesTheQueue(): void {
    $backend = new RecordingQueueBackend();

    $this->createContext($backend)->queueEmpty('behat_test');

    $this->assertSame([['queueDelete', ['behat_test']]], $backend->calls);
  }

  public function testProcessItemsPassesTheLeaseTime(): void {
    $backend = new RecordingQueueBackend();
    $backend->processed = 3;

    $this->createContext($backend, ['queue' => ['lease_time' => 45]])->queueProcessItems('3', 'behat_test');

    $this->assertSame([['queueProcess', ['behat_test', 3, 45]]], $backend->calls);
  }

  public function testProcessItemsFailsWhenTheQueueRunsOut(): void {
    $backend = new RecordingQueueBackend();
    $backend->processed = 1;

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Queue "behat_test" has no more items to process. Processed 1 of 3 requested items.');

    $this->createContext($backend)->queueProcessItems('3', 'behat_test');
  }

  public function testProcessAllStopsBelowTheLimit(): void {
    $backend = new RecordingQueueBackend();
    $backend->processed = 2;

    $this->createContext($backend, ['queue' => ['process_limit' => 5]])->queueProcessAll('behat_test');

    $this->assertSame([['queueProcess', ['behat_test', 5, 30]]], $backend->calls);
  }

  public function testProcessAllFailsAtTheLimit(): void {
    $backend = new RecordingQueueBackend();
    $backend->processed = 5;

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Queue "behat_test" processing reached the safety limit of 5 items.');

    $this->createContext($backend, ['queue' => ['process_limit' => 5]])->queueProcessAll('behat_test');
  }

  public function testAssertItemCountReadsTheCount(): void {
    $backend = new RecordingQueueBackend();
    $backend->count = 2;

    $this->createContext($backend)->queueAssertItemCount('behat_test', '2');

    $this->assertSame([['queueCountItems', ['behat_test']]], $backend->calls);
  }

  public function testAssertItemCountFailsOnAnotherCount(): void {
    $backend = new RecordingQueueBackend();
    $backend->count = 3;

    $this->expectException(AssertionException::class);
    $this->expectExceptionMessage('Expected the queue "behat_test" to have 2 items, but it has 3.');

    $this->createContext($backend)->queueAssertItemCount('behat_test', '2');
  }

  public function testAssertEmptyFailsOnItems(): void {
    $backend = new RecordingQueueBackend();
    $backend->count = 2;

    $this->expectException(AssertionException::class);
    $this->expectExceptionMessage('Expected the queue "behat_test" to be empty, but it has 2 items.');

    $this->createContext($backend)->queueAssertEmpty('behat_test');
  }

  public function testTeardownDeletesEveryQueueTheScenarioUsedOnce(): void {
    $backend = new RecordingQueueBackend();
    $context = $this->createContext($backend);

    $context->queueAssertEmpty('first');
    $context->queueAssertEmpty('first');
    $context->queueEmpty('second');
    $backend->calls = [];

    $context->queueAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([['queueDelete', ['first']], ['queueDelete', ['second']]], $backend->calls);

    $backend->calls = [];
    $context->queueAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([], $backend->calls, 'The queues are forgotten once deleted.');
  }

  public function testTeardownOfScenarioUsingNoQueueTouchesNoBackend(): void {
    $this->expectNotToPerformAssertions();

    // The context holds no backend registry, so resolving a backend would
    // throw.
    (new QueueTraitTestImplementation())->queueAfterScenario($this->createAfterScenarioScope());
  }

  public function testSkipTagKeepsTheQueues(): void {
    $backend = new RecordingQueueBackend();
    $context = $this->createContext($backend);

    $context->queueEmpty('first');
    $backend->calls = [];

    $context->queueAfterScenario($this->createAfterScenarioScope(['behat-steps-skip:QueueTrait']));

    $this->assertSame([], $backend->calls);
  }

  public function testStepsFailWithoutQueueBackend(): void {
    $registry = new BackendRegistry(['blackbox' => $this->createStub(BlackboxBackendInterface::class)]);
    $registry->setScenarioBackends(['blackbox' => 'blackbox']);

    $context = new QueueTraitTestImplementation();
    $context->setBackendRegistry($registry);

    $this->expectException(UnsupportedBackendActionException::class);
    $this->expectExceptionMessageMatches('/No backend provides ".*QueueCapabilityInterface"/');

    $context->queueAssertEmpty('behat_test');
  }

  public function testAddItemFallsThroughToTheBackendAddingItems(): void {
    $backend = new RecordingQueueBackend();
    $registry = new BackendRegistry(['drush' => $this->createQueueOnlyBackend(), 'drupal' => $backend]);
    $registry->setScenarioBackends(['drush' => 'drush', 'drupal' => 'drupal']);

    $context = new QueueTraitTestImplementation();
    $context->setBackendRegistry($registry);

    $context->queueAddItem('behat_test', new TableNode([['data', '{"nid":1}']]));

    $this->assertSame([['queueAddItem', ['behat_test', ['nid' => 1]]]], $backend->calls);
  }

  public function testAddItemFailsWithoutBackendAddingItems(): void {
    $registry = new BackendRegistry(['drush' => $this->createQueueOnlyBackend()]);
    $registry->setScenarioBackends(['drush' => 'drush']);

    $context = new QueueTraitTestImplementation();
    $context->setBackendRegistry($registry);

    $this->expectException(UnsupportedBackendActionException::class);
    $this->expectExceptionMessageMatches('/No backend provides ".*QueueItemCapabilityInterface"/');

    $context->queueAddItem('behat_test', new TableNode([['data', '{"nid":1}']]));
  }

  /**
   * Creates a backend serving the queue capability but not the queue items.
   */
  protected function createQueueOnlyBackend(): BackendInterface&QueueCapabilityInterface&Stub {
    /** @var \DrevOps\BehatSteps\Backend\BackendInterface&\DrevOps\BehatSteps\Backend\Drupal\Capability\QueueCapabilityInterface&\PHPUnit\Framework\MockObject\Stub $backend */
    $backend = $this->createStubForIntersectionOfInterfaces([BackendInterface::class, QueueCapabilityInterface::class]);
    $backend->method('isBootstrapped')->willReturn(TRUE);

    return $backend;
  }

  /**
   * Creates a context whose scenario lists the given backend.
   *
   * @param \DrevOps\BehatSteps\Tests\Unit\Backend\Fixtures\RecordingQueueBackend $backend
   *   The backend serving the queues.
   * @param array<string, array<string, mixed>> $config
   *   The trait options, keyed by trait group.
   */
  protected function createContext(RecordingQueueBackend $backend, array $config = []): QueueTraitTestImplementation {
    $registry = new BackendRegistry(['drupal' => $backend]);
    $registry->setScenarioBackends(['drupal' => 'drupal']);

    $context = new QueueTraitTestImplementation($config);
    $context->setBackendRegistry($registry);

    return $context;
  }

}

/**
 * Test implementation of QueueTrait.
 */
class QueueTraitTestImplementation extends WebRawContext {

  use QueueTrait;

}
