<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Steps\Web;

use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Mink;
use Behat\Mink\Session;
use DrevOps\BehatSteps\Extension\Browser\Capability\CookieCapabilityInterface;
use DrevOps\BehatSteps\Steps\Web\CookieTrait;
use DrevOps\BehatSteps\Tests\Unit\Extension\Browser\Fixtures\AnyDriverAdapter;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use DrevOps\BehatSteps\WebRawContext;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests setting and removing cookies and reading their security attributes.
 */
#[CoversTrait(CookieTrait::class)]
class CookieTraitTest extends UnitTestCase {

  /**
   * A test implementation of CookieTrait.
   */
  protected CookieTraitTestImplementation $testObject;

  /**
   * The adapter the steps resolve.
   */
  protected AnyDriverAdapter $adapter;

  /**
   * URL the session reports.
   */
  protected string $url = 'http://example.com/page';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $session = $this->createStub(Session::class);
    $session->method('getDriver')->willReturn($this->createStub(DriverInterface::class));
    $session->method('getCurrentUrl')->willReturnCallback(fn(): string => $this->url);

    $mink = new Mink(['default' => $session]);
    $mink->setDefaultSessionName('default');

    $this->testObject = new CookieTraitTestImplementation();
    $this->testObject->setMink($mink);
    $this->testObject->getBrowserCapabilityResolver()->registerAdapter(AnyDriverAdapter::class);

    $adapter = $this->testObject->browserDriverFor(CookieCapabilityInterface::class);

    if (!$adapter instanceof AnyDriverAdapter) {
      $this->fail('The registered adapter was not resolved.');
    }

    $this->adapter = $adapter;
  }

  public function testTeardownRemovesTheCookiesOnce(): void {
    $this->testObject->cookieSetWithValue('region', 'a b');
    $this->testObject->cookieAfterScenario($this->createAfterScenarioScope());
    $this->testObject->cookieAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([['cookieDelete', 'region'], ['cookieSet', 'region', 'a%20b'], ['cookieDelete', 'region']], $this->adapter->cookieCalls);
  }

  public function testSkippedTeardownKeepsTheCookies(): void {
    $this->testObject->cookieSetWithValue('region', 'vic');
    $this->testObject->cookieAfterScenario($this->createAfterScenarioScope(['behat-steps-skip:CookieTrait']));
    $this->testObject->cookieAfterScenario($this->createAfterScenarioScope());

    $this->assertSame([['cookieDelete', 'region'], ['cookieSet', 'region', 'vic']], $this->adapter->cookieCalls, 'A skipped teardown also forgets the cookies.');
  }

  /**
   * Tests that a cookie is written only under a valid name.
   *
   * @param string $name
   *   The cookie name.
   * @param bool $is_valid
   *   Whether a cookie can have the name.
   */
  #[DataProvider('dataProviderCookieName')]
  public function testCookieName(string $name, bool $is_valid): void {
    if (!$is_valid) {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage(sprintf('The name must be a cookie name without spaces, "=", ";" or ",", but "%s" was given.', $name));
    }

    $this->testObject->cookieDeleteWithName($name);

    $this->assertSame([['cookieDelete', $name]], $this->adapter->cookieCalls);
  }

  public static function dataProviderCookieName(): \Iterator {
    yield 'word' => ['region', TRUE];
    yield 'digits' => ['123', TRUE];
    yield 'brackets' => ['prefs[theme]', TRUE];
    yield 'empty' => ['', FALSE];
    yield 'space' => ['my region', FALSE];
    yield 'equals sign' => ['a=b', FALSE];
    yield 'semicolon' => ['a;b', FALSE];
    yield 'trailing line break' => ["a\n", FALSE];
  }

  public function testBlankPageReceivesNoCookie(): void {
    $this->url = 'about:blank';

    try {
      $this->testObject->cookieSet('region', 'vic');
      $this->fail('A cookie was set without a page.');
    }
    catch (\RuntimeException) {
      $this->assertSame([], $this->adapter->cookieCalls);
    }
  }

  public function testBlankPageHasNoCookie(): void {
    $this->url = 'about:blank';
    $this->adapter->cookieAttributes = ['Secure' => TRUE, 'HttpOnly' => TRUE, 'SameSite' => 'Lax'];

    $this->expectException(ExpectationException::class);
    $this->expectExceptionMessage('The cookie "id" was not set.');

    $this->testObject->cookieAssertNotHasFlag('id', 'Secure');
  }

  /**
   * Tests how a failure shows the value of a cookie.
   *
   * @param string $value
   *   The value the cookie holds.
   * @param string $expected
   *   The value the message shows.
   */
  #[DataProvider('dataProviderFailureShortensLongValue')]
  public function testFailureShortensLongValue(string $value, string $expected): void {
    AnyDriverAdapter::$cookies = [['name' => 'id', 'value' => $value]];

    try {
      $this->testObject->cookieAssertExists('id', 'other');
      $this->fail('A cookie with another value passed.');
    }
    catch (ExpectationException $exception) {
      $this->assertSame(sprintf('The cookie "id" was set with the value "%s", but it should be "other".', $expected), $exception->getMessage());
    }
    finally {
      AnyDriverAdapter::$cookies = [];
    }
  }

  public static function dataProviderFailureShortensLongValue(): \Iterator {
    yield 'short' => ['dark', 'dark'];
    yield 'at the limit' => [str_repeat('a', 16), str_repeat('a', 16)];
    yield 'long' => ['abcd' . str_repeat('e', 28), 'abcd... (32 characters)'];
  }

  /**
   * Tests that an attribute the browser driver cannot tell never passes.
   *
   * @param string $method
   *   The assertion.
   * @param array<int, string> $arguments
   *   Its arguments after the cookie name.
   * @param string $attribute
   *   The attribute the failure names.
   */
  #[DataProvider('dataProviderUnknownAttributeIsUnsupported')]
  public function testUnknownAttributeIsUnsupported(string $method, array $arguments, string $attribute): void {
    $this->adapter->cookieAttributes = ['Secure' => NULL, 'HttpOnly' => NULL, 'SameSite' => NULL];

    $this->expectException(UnsupportedDriverActionException::class);
    $this->expectExceptionMessage(sprintf('The attribute "%s" of the cookie "100%%s" cannot be read through', $attribute));

    $this->testObject->{$method}('100%s', ...$arguments);
  }

  public static function dataProviderUnknownAttributeIsUnsupported(): \Iterator {
    yield 'flag' => ['cookieAssertHasFlag', ['secure'], 'Secure'];
    yield 'no flag' => ['cookieAssertNotHasFlag', ['HttpOnly'], 'HttpOnly'];
    yield 'value' => ['cookieAssertAttributeEqualsWithName', ['SameSite', 'Lax'], 'SameSite'];
  }

  /**
   * Tests the arguments the attribute assertion rejects.
   *
   * @param string $attribute
   *   The attribute.
   * @param string $value
   *   The value.
   * @param string $expected_message
   *   The expected message.
   */
  #[DataProvider('dataProviderAttributeArgumentsAreChecked')]
  public function testAttributeArgumentsAreChecked(string $attribute, string $value, string $expected_message): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($expected_message);

    $this->testObject->cookieAssertAttributeEquals('id', $attribute, $value);
  }

  public static function dataProviderAttributeArgumentsAreChecked(): \Iterator {
    yield 'attribute' => ['Path', '/', 'The attribute must be "SameSite", but "Path" was given.'];
    yield 'value' => ['SameSite', 'Loose', 'The value must be "Strict" or "Lax" or "None", but "Loose" was given.'];
  }

}

/**
 * Test implementation of CookieTrait.
 */
class CookieTraitTestImplementation extends WebRawContext {

  use CookieTrait;

}
