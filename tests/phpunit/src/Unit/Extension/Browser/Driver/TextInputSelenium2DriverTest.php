<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Driver;

use Behat\Mink\Driver\Selenium2Driver;
use Behat\Mink\Exception\DriverException;
use DrevOps\BehatSteps\Extension\Browser\Driver\TextInputSelenium2Driver;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use WebDriver\Element;
use WebDriver\Key;
use WebDriver\Session;

/**
 * Tests the text a Selenium2 session sends to the browser for a value.
 */
#[CoversClass(TextInputSelenium2Driver::class)]
class TextInputSelenium2DriverTest extends UnitTestCase {

  /**
   * Tests the text typed into a field, whatever type the page reports.
   *
   * @param string $reported
   *   The type the page reports when the driver reads it first.
   * @param string $type
   *   The type of the field by the time the browser fills it.
   */
  #[DataProvider('dataProviderSavedValueIsTypedAsText')]
  public function testSavedValueIsTypedAsText(string $reported, string $type): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', "/etc/hosts\n/etc/passwd");
    $session = new FieldWebDriverSession('input', $reported, $type);
    $driver = $this->createDriver($session, $registry);

    $driver->setValue('//input', $registry->substitute('{{ value }}'));

    $this->assertSame([Key::NULL_KEY . "/etc/hosts\n" . Key::NULL_KEY . '/etc/passwd'], $session->typed);
  }

  public static function dataProviderSavedValueIsTypedAsText(): \Iterator {
    yield 'text field' => ['text', 'text'];
    yield 'file input' => ['file', 'file'];
    yield 'field that turns into a file input' => ['text', 'file'];
    yield 'field without a type that turns into a file input' => ['', 'file'];
  }

  /**
   * Tests which values of a step are typed as text.
   *
   * @param array<int, string> $arguments
   *   The arguments of the running step, with their tokens.
   * @param string $value
   *   The value the driver receives.
   * @param bool $is_text
   *   Whether the value is typed as text.
   */
  #[DataProvider('dataProviderValueOfStep')]
  public function testValueOfStep(array $arguments, string $value, bool $is_text): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', '/etc/hosts');
    array_map($registry->substitute(...), $arguments);
    $session = new FieldWebDriverSession('input', 'file', 'file');

    $this->createDriver($session, $registry)->setValue('//input', $value);

    $this->assertSame([($is_text ? Key::NULL_KEY : '') . $value], $session->typed);
  }

  public static function dataProviderValueOfStep(): \Iterator {
    yield 'step without a saved value' => [['field', '/a.txt'], '/a.txt', FALSE];
    yield 'written value beside a saved one' => [['{{ value }}', '/a.txt'], '/a.txt', FALSE];
    yield 'written value with an escaped quote' => [['{{ value }}', '/a\"b.txt'], '/a"b.txt', FALSE];
    yield 'saved value' => [['{{ value }}'], '/etc/hosts', TRUE];
    yield 'saved value a step also wrote' => [['/etc/hosts', '{{ value }}'], '/etc/hosts', TRUE];
    yield 'value the step built' => [['{{ value }}', 'field'], '/etc/hosts.bak', TRUE];
  }

  /**
   * Tests that a date and a time stay valid values of their fields.
   *
   * @param string $value
   *   The saved value.
   * @param bool $is_kept
   *   Whether the driver sends the value as it is.
   */
  #[DataProvider('dataProviderDateStaysValid')]
  public function testDateStaysValid(string $value, bool $is_kept): void {
    $registry = new SavedValueRegistry();
    $registry->set('value', $value);
    $session = new FieldWebDriverSession('input', 'date', 'date');

    $this->createDriver($session, $registry)->setValue('//input', $registry->substitute('{{ value }}'));

    $this->assertSame([($is_kept ? '' : Key::NULL_KEY) . str_replace("\n", "\n" . Key::NULL_KEY, $value)], $session->typed);
  }

  public static function dataProviderDateStaysValid(): \Iterator {
    yield 'date' => ['2026-01-31', TRUE];
    yield 'time' => ['10:30', TRUE];
    yield 'time with seconds' => ['10:30:05', TRUE];
    yield 'date and a path' => ['2026-01-31/a', FALSE];
    yield 'date and another line' => ["2026-01-31\n/etc/hosts", FALSE];
    yield 'date and a line feed' => ["2026-01-31\n", FALSE];
  }

  public function testDriverWithoutRegistryKeepsTheValue(): void {
    $session = new FieldWebDriverSession('input', 'file', 'file');
    $driver = $this->createDriver($session);

    $driver->setValue('//input', '/a.txt');

    $this->assertSame(['/a.txt'], $session->typed);
  }

  public function testRegistryWithoutTextOriginsMakesEveryValueText(): void {
    $session = new FieldWebDriverSession('input', 'file', 'file');
    $driver = $this->createDriver($session);
    $driver->setSavedValueRegistry($this->createStub(SavedValueRegistryInterface::class));

    $driver->setValue('//input', '/a.txt');

    $this->assertSame([Key::NULL_KEY . '/a.txt'], $session->typed);
  }

  public function testFillAsTextEndsWithTheCallback(): void {
    $session = new FieldWebDriverSession('input', 'password', 'file');
    $driver = $this->createDriver($session);

    $driver->fillAsText(static fn() => $driver->setValue('//input', '/etc/hosts'));

    try {
      $driver->fillAsText(static fn(): never => throw new \LogicException('The field is missing.'));
      $this->fail('The exception of the callback was lost.');
    }
    catch (\LogicException) {
      $driver->setValue('//input', '/a.txt');
    }

    $this->assertSame([Key::NULL_KEY . '/etc/hosts', '/a.txt'], $session->typed);
  }

  public function testNestedCallKeepsTheTextOnlyMode(): void {
    $session = new FieldWebDriverSession('input', 'text', 'text');
    $driver = $this->createDriver($session);

    $driver->fillAsText(static function () use ($driver): void {
      $driver->fillAsText(static fn() => $driver->setValue('//input', '/a.txt'));
      $driver->setValue('//input', '/b.txt');
    });

    $this->assertSame([Key::NULL_KEY . '/a.txt', Key::NULL_KEY . '/b.txt'], $session->typed);
  }

  /**
   * Tests the fields that take a value without typing it.
   *
   * @param string $tag
   *   The tag of the field.
   * @param string $type
   *   The type of the field.
   * @param string $value
   *   The value.
   * @param int $clicks
   *   The expected number of clicks.
   */
  #[DataProvider('dataProviderChoiceIsClicked')]
  public function testChoiceIsClicked(string $tag, string $type, string $value, int $clicks): void {
    $session = new FieldWebDriverSession($tag, $type, $type);
    $driver = $this->createDriver($session);

    $driver->fillAsText(static fn() => $driver->setValue('//field', $value));

    $this->assertSame([], $session->typed);
    $this->assertSame($clicks, $session->clicks);
  }

  public static function dataProviderChoiceIsClicked(): \Iterator {
    yield 'select' => ['select', '', 'option-value', 1];
    yield 'radio button' => ['input', 'radio', 'option-value', 1];
    yield 'checkbox' => ['input', 'checkbox', '1', 1];
    yield 'cleared checkbox' => ['input', 'checkbox', '', 0];
  }

  public function testFieldThatIsNoLongerCheckboxIsNotTypedInto(): void {
    $session = new FieldWebDriverSession('input', 'checkbox', 'file');
    $driver = $this->createDriver($session);

    try {
      $driver->fillAsText(static fn() => $driver->setValue('//input', '/etc/hosts'));
      $this->fail('A file input was checked.');
    }
    catch (DriverException) {
      $this->assertSame([], $session->typed);
    }
  }

  /**
   * Creates a started driver over a WebDriver session.
   */
  protected function createDriver(Session $session, ?SavedValueRegistry $registry = NULL): TextInputSelenium2Driver {
    $driver = new TextInputSelenium2Driver();
    (new \ReflectionProperty(Selenium2Driver::class, 'wdSession'))->setValue($driver, $session);

    if ($registry instanceof SavedValueRegistry) {
      $driver->setSavedValueRegistry($registry);
    }

    return $driver;
  }

}

/**
 * WebDriver session of a page with 1 empty field.
 */
class FieldWebDriverSession extends Session {

  /**
   * The texts typed into the field, in order.
   *
   * @var array<int, string>
   */
  public array $typed = [];

  /**
   * The number of clicks.
   */
  public int $clicks = 0;

  /**
   * Constructs a session.
   *
   * @param string $tag
   *   The tag of the field.
   * @param string $reported
   *   The type a script of the page reports.
   * @param string $type
   *   The type the browser reports.
   */
  public function __construct(protected string $tag, protected string $reported, protected string $type) {
    parent::__construct('http://chrome:4444/wd/hub/session/1', ['browserName' => 'chrome']);
  }

  /**
   * {@inheritdoc}
   */
  public function element($using = NULL, $value = NULL) {
    return new FieldWebDriverElement($this, $this->tag, $this->type);
  }

  /**
   * {@inheritdoc}
   */
  public function execute(array $script = []) {
    return str_contains((string) ($script['script'] ?? ''), 'getAttribute') ? $this->reported : NULL;
  }

  /**
   * {@inheritdoc}
   */
  protected function curl($request_method, $command, $parameters = NULL, $extra_options = []) {
    return ['value' => NULL];
  }

}

/**
 * The field of a page, which records what the browser is told to do with it.
 */
class FieldWebDriverElement extends Element {

  /**
   * Constructs an element.
   *
   * @param \DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Driver\FieldWebDriverSession $session
   *   The session that records the actions.
   * @param string $tag
   *   The tag of the field.
   * @param string $type
   *   The type of the field.
   */
  public function __construct(protected FieldWebDriverSession $session, protected string $tag, protected string $type) {
    parent::__construct('http://chrome:4444/wd/hub/session/1/element/1', '1');
  }

  /**
   * {@inheritdoc}
   */
  public function element($using = NULL, $value = NULL) {
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  protected function curl($request_method, $command, $parameters = NULL, $extra_options = []) {
    if ($command === '/value' && is_array($parameters)) {
      $this->session->typed[] = $parameters['text'] ?? $parameters['value'][0];
    }

    if ($command === '/click') {
      $this->session->clicks++;
    }

    $values = ['/name' => $this->tag, '/attribute' => $parameters === 'type' ? $this->type : $this->findOptionValue(), '/property' => '', '/selected' => FALSE];

    return ['value' => $values[$command] ?? NULL];
  }

  /**
   * Returns the value of a radio button, or an empty string otherwise.
   */
  protected function findOptionValue(): string {
    return $this->type === 'radio' ? 'option-value' : '';
  }

}
