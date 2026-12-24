<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Behat\Hook\AfterScenario;
use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Step\Given;
use Behat\Step\Then;
use DrevOps\BehatSteps\Extension\Browser\Capability\CookieCapabilityInterface;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Steps\Helper\Web\OriginTrait;

/**
 * Set, remove and assert browser cookies.
 *
 * - Set or remove a cookie, such as a dismissed banner or a chosen region.
 * - Assert cookie existence and values with exact or partial matching.
 * - Assert the `Secure`, `HttpOnly` and `SameSite` attributes of a cookie.
 * - Remove every cookie a step set after the scenario.
 *
 * A cookie belongs to a site, so visit a page of the site before a step that
 * sets or removes one. The site receives the cookie from the next page load.
 *
 * The Chrome browser driver reports all 3 attributes. Over HTTP, BrowserKit
 * reports `Secure` only for a cookie that the last response set. Selenium2
 * reports `SameSite` only when it is `Strict`, because a browser returns its
 * default for a cookie without the attribute. A step that needs an attribute
 * the driver cannot report fails as unsupported.
 *
 * Skip processing with tag: `@behat-steps-skip:CookieTrait`.
 *
 * @title Cookies
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait CookieTrait {

  use OriginTrait;

  /**
   * Attributes a cookie either has or has not.
   */
  protected const array COOKIE_FLAGS = ['Secure', 'HttpOnly'];

  /**
   * Attributes a cookie has with a value, mapped to the values.
   */
  protected const array COOKIE_ATTRIBUTES = ['SameSite' => ['Strict', 'Lax', 'None']];

  /**
   * Names of the cookies the steps set, keyed by origin.
   *
   * @var array<string, array<int, string>>
   */
  protected array $cookieNames = [];

  /**
   * Remove the cookies the scenario's steps set.
   */
  #[AfterScenario]
  public function cookieAfterScenario(AfterScenarioScope $scope): void {
    $names = $this->cookieNames;
    $this->cookieNames = [];

    if ($this->skipTag(__TRAIT__, $scope)) {
      return;
    }

    // Mink resets a WebDriver session by deleting only the cookies its last
    // page can see, so a cookie of another site would stay.
    $this->originCleanEach($names, fn(string $name) => $this->cookieDelete($name));
  }

  /**
   * Set a cookie for the site of the open page.
   *
   * @code
   * Given the cookie "region" has the value "vic"
   * @endcode
   *
   * @actor:system
   */
  #[Given('the cookie :name has the value :value')]
  public function cookieSetWithValue(string $name, string $value): void {
    $this->cookieSet($name, $value);
  }

  /**
   * Remove a cookie from the site of the open page.
   *
   * @code
   * Given the cookie "region" does not exist
   * @endcode
   *
   * @actor:system
   */
  #[Given('the cookie :name does not exist')]
  public function cookieDeleteWithName(string $name): void {
    $this->cookieDelete($name);
  }

  /**
   * Assert that a cookie exists.
   *
   * @code
   * Then the cookie "session_id" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name should exist')]
  public function cookieAssertExistsWithName(string $name): void {
    $this->cookieAssertExists($name);
  }

  /**
   * Assert that a cookie exists with a specific value.
   *
   * @code
   * Then the cookie "language" with the value "en" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name with the value :value should exist')]
  public function cookieAssertExistsWithNameValue(string $name, string $value): void {
    $this->cookieAssertExists($name, $value);
  }

  /**
   * Assert that a cookie exists with a value containing a partial value.
   *
   * @code
   * Then the cookie "preferences" with a value containing "darkmode" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name with a value containing :partial_value should exist')]
  public function cookieAssertExistsWithNamePartialValue(string $name, string $partial_value): void {
    $this->cookieAssertExists($name, $partial_value, FALSE, TRUE);
  }

  /**
   * Assert that a cookie with a partial name exists.
   *
   * @code
   * Then a cookie with a name containing "session" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('a cookie with a name containing :partial_name should exist')]
  public function cookieAssertExistsWithPartialName(string $partial_name): void {
    $this->cookieAssertExists($partial_name, NULL, TRUE);
  }

  /**
   * Assert that a cookie with a partial name and value exists.
   *
   * @code
   * Then a cookie with a name containing "user" and the value "admin" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('a cookie with a name containing :partial_name and the value :value should exist')]
  public function cookieAssertExistsWithPartialNameValue(string $partial_name, string $value): void {
    $this->cookieAssertExists($partial_name, $value, TRUE);
  }

  /**
   * Assert that a cookie with a partial name and partial value exists.
   *
   * @code
   * Then a cookie with a name containing "user" and a value containing "admin" should exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('a cookie with a name containing :partial_name and a value containing :partial_value should exist')]
  public function cookieAssertExistsWithPartialNamePartialValue(string $partial_name, string $partial_value): void {
    $this->cookieAssertExists($partial_name, $partial_value, TRUE, TRUE);
  }

  /**
   * Assert that a cookie does not exist.
   *
   * @code
   * Then the cookie "old_session" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name should not exist')]
  public function cookieAssertNotExistsWithName(string $name): void {
    $this->cookieAssertNotExists($name);
  }

  /**
   * Assert that a cookie with a specific value does not exist.
   *
   * @code
   * Then the cookie "language" with the value "fr" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name with the value :value should not exist')]
  public function cookieAssertNotExistsWithNameValue(string $name, string $value): void {
    $this->cookieAssertNotExists($name, $value);
  }

  /**
   * Assert that a cookie with a value containing a partial value does not exist.
   *
   * @code
   * Then the cookie "preferences" with a value containing "lightmode" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name with a value containing :partial_value should not exist')]
  public function cookieAssertNotExistsWithNamePartialValue(string $name, string $partial_value): void {
    $this->cookieAssertNotExists($name, $partial_value, FALSE, TRUE);
  }

  /**
   * Assert that a cookie with a partial name does not exist.
   *
   * @code
   * Then a cookie with a name containing "old" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('a cookie with a name containing :partial_name should not exist')]
  public function cookieAssertNotExistsWithPartialName(string $partial_name): void {
    $this->cookieAssertNotExists($partial_name, NULL, TRUE);
  }

  /**
   * Assert that a cookie with a partial name and value does not exist.
   *
   * @code
   * Then a cookie with a name containing "user" and the value "guest" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('a cookie with a name containing :partial_name and the value :value should not exist')]
  public function cookieAssertNotExistsWithPartialNameValue(string $partial_name, string $value): void {
    $this->cookieAssertNotExists($partial_name, $value, TRUE);
  }

  /**
   * Assert that a cookie with a partial name and partial value does not exist.
   *
   * @code
   * Then a cookie with a name containing "user" and a value containing "guest" should not exist
   * @endcode
   *
   * @actor:system
   */
  #[Then('a cookie with a name containing :partial_name and a value containing :partial_value should not exist')]
  public function cookieAssertNotExistsWithPartialNamePartialValue(string $partial_name, string $partial_value): void {
    $this->cookieAssertNotExists($partial_name, $partial_value, TRUE, TRUE);
  }

  /**
   * Assert that a cookie has a security flag.
   *
   * The flag is `Secure` or `HttpOnly`.
   *
   * @code
   * Then the cookie "SESSabc" should have the flag "HttpOnly"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name should have the flag :flag')]
  public function cookieAssertHasFlag(string $name, string $flag): void {
    if (!$this->cookieHasFlag($name, $flag)) {
      throw new ExpectationException(sprintf('The cookie "%s" does not have the flag "%s", but it should.', $name, $flag), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a cookie does not have a security flag.
   *
   * The flag is `Secure` or `HttpOnly`.
   *
   * @code
   * Then the cookie "XSRF-TOKEN" should not have the flag "HttpOnly"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name should not have the flag :flag')]
  public function cookieAssertNotHasFlag(string $name, string $flag): void {
    if ($this->cookieHasFlag($name, $flag)) {
      throw new ExpectationException(sprintf('The cookie "%s" has the flag "%s", but it should not.', $name, $flag), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a cookie has a security attribute with a value.
   *
   * The attribute is `SameSite`, and its value is `Strict`, `Lax` or `None`.
   *
   * @code
   * Then the cookie "SESSabc" should have the attribute "SameSite" with the value "Lax"
   * @endcode
   *
   * @actor:system
   */
  #[Then('the cookie :name should have the attribute :attribute with the value :value')]
  public function cookieAssertAttributeEqualsWithName(string $name, string $attribute, string $value): void {
    $this->cookieAssertAttributeEquals($name, $attribute, $value);
  }

  /**
   * Set a cookie for the site of the open page, on every path.
   *
   * The cookie is removed after the scenario.
   *
   * @param string $name
   *   The cookie name.
   * @param string $value
   *   The literal value, which is URL-encoded for the browser.
   *
   * @throws \RuntimeException
   *   When the name is not valid or no page of a website is open.
   */
  public function cookieSet(string $name, string $value): void {
    $adapter = $this->browserDriverFor(CookieCapabilityInterface::class);
    $name = $this->cookieParseName($name);
    $origin = $this->originGet();

    // A cookie of the same name on a longer path would hide the new one.
    $adapter->cookieDelete($name);
    $adapter->cookieSet($name, rawurlencode($value));

    $this->cookieNames[$origin][] = $name;
  }

  /**
   * Delete every cookie with a name that the open page can see.
   *
   * Does nothing when there is none.
   *
   * @param string $name
   *   The cookie name.
   *
   * @throws \RuntimeException
   *   When the name is not valid or no page of a website is open.
   */
  public function cookieDelete(string $name): void {
    $adapter = $this->browserDriverFor(CookieCapabilityInterface::class);
    $name = $this->cookieParseName($name);
    $this->originGet();

    $adapter->cookieDelete($name);
  }

  /**
   * Check whether a cookie has a security flag.
   *
   * @param string $name
   *   The cookie name.
   * @param string $flag
   *   The flag: 'Secure' or 'HttpOnly'.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the cookie was not set.
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot tell whether the cookie has the flag.
   */
  public function cookieHasFlag(string $name, string $flag): bool {
    return (bool) $this->cookieGetAttribute($name, $this->cookieParseChoice('flag', $flag, self::COOKIE_FLAGS));
  }

  /**
   * Assert that a cookie has a security attribute with a value.
   *
   * @param string $name
   *   The cookie name.
   * @param string $attribute
   *   The attribute: 'SameSite'.
   * @param string $value
   *   The expected value: 'Strict', 'Lax' or 'None'.
   */
  public function cookieAssertAttributeEquals(string $name, string $attribute, string $value): void {
    $attribute = $this->cookieParseChoice('attribute', $attribute, array_keys(self::COOKIE_ATTRIBUTES));
    $value = $this->cookieParseChoice('value', $value, self::COOKIE_ATTRIBUTES[$attribute]);
    $actual = (string) $this->cookieGetAttribute($name, $attribute);

    if ($actual === '') {
      throw new ExpectationException(sprintf('The cookie "%s" does not have the attribute "%s", but it should have the value "%s".', $name, $attribute, $value), $this->getSession()->getDriver());
    }

    if (strcasecmp($actual, $value) !== 0) {
      throw new ExpectationException(sprintf('The cookie "%s" has the attribute "%s" with the value "%s", but it should have the value "%s".', $name, $attribute, $actual, $value), $this->getSession()->getDriver());
    }
  }

  /**
   * Get a security attribute of a cookie.
   *
   * @param string $name
   *   The cookie name.
   * @param string $attribute
   *   The attribute: 'Secure', 'HttpOnly' or 'SameSite'.
   *
   * @return bool|string
   *   Whether the cookie has the flag, or the value of 'SameSite', empty when
   *   the cookie has none.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   *   When the cookie was not set.
   * @throws \Behat\Mink\Exception\UnsupportedDriverActionException
   *   When the browser driver cannot tell whether the cookie has it.
   */
  protected function cookieGetAttribute(string $name, string $attribute): bool|string {
    $adapter = $this->browserDriverFor(CookieCapabilityInterface::class);
    $driver = $this->getSession()->getDriver();
    $attributes = $this->originFind() === NULL ? NULL : $adapter->cookieFindAttributes($name);

    if ($attributes === NULL) {
      throw new ExpectationException(sprintf('The cookie "%s" was not set.', $name), $driver);
    }

    $value = $attributes[$attribute] ?? NULL;

    if ($value === NULL) {
      // The exception formats its message, so a percent sign is escaped.
      throw new UnsupportedDriverActionException(sprintf('The attribute "%s" of the cookie "%s" cannot be read through %%s.', $attribute, str_replace('%', '%%', $name)), $driver);
    }

    return $value;
  }

  /**
   * Parse a cookie name.
   *
   * @param string $name
   *   The name.
   *
   * @return string
   *   The name.
   *
   * @throws \RuntimeException
   *   When a cookie cannot have the name.
   */
  protected function cookieParseName(string $name): string {
    if (preg_match('/^[^\x00-\x20\x7F=;,]+$/D', $name) !== 1) {
      throw new \RuntimeException(sprintf('The name must be a cookie name without spaces, "=", ";" or ",", but "%s" was given.', $name));
    }

    return $name;
  }

  /**
   * Parse a step argument that is 1 of a few words, in any case.
   *
   * @param string $argument
   *   The name of the argument, for the failure message.
   * @param string $value
   *   The value given.
   * @param array<int, string> $choices
   *   The words the argument accepts.
   *
   * @return string
   *   The matching word.
   *
   * @throws \RuntimeException
   *   When the value is none of them.
   */
  protected function cookieParseChoice(string $argument, string $value, array $choices): string {
    foreach ($choices as $choice) {
      if (strcasecmp($choice, $value) === 0) {
        return $choice;
      }
    }

    throw new \RuntimeException(sprintf('The %s must be "%s", but "%s" was given.', $argument, implode('" or "', $choices), $value));
  }

  /**
   * Assert that a cookie exists.
   */
  public function cookieAssertExists(string $name, ?string $value = NULL, bool $is_partial_name = FALSE, bool $is_partial_value = FALSE): void {
    $cookie = $this->cookieFindByName($name, $is_partial_name);

    if ($cookie === NULL) {
      $message = $is_partial_name ? sprintf('No cookie with a name containing "%s" was set.', $name) : sprintf('The cookie "%s" was not set.', $name);

      throw new ExpectationException($message, $this->getSession()->getDriver());
    }

    if ($value === NULL) {
      return;
    }

    $subject = $is_partial_name ? sprintf('A cookie with a name containing "%s"', $name) : sprintf('The cookie "%s"', $name);

    if ($is_partial_value && !str_contains((string) $cookie['value'], $value)) {
      throw new ExpectationException(sprintf('%s was set with the value "%s", but it should contain "%s".', $subject, $this->cookieFormatValue((string) $cookie['value']), $value), $this->getSession()->getDriver());
    }

    if (!$is_partial_value && $cookie['value'] !== $value) {
      throw new ExpectationException(sprintf('%s was set with the value "%s", but it should be "%s".', $subject, $this->cookieFormatValue((string) $cookie['value']), $value), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that a cookie does not exist.
   */
  public function cookieAssertNotExists(string $name, ?string $value = NULL, bool $is_partial_name = FALSE, bool $is_partial_value = FALSE): void {
    $cookie = $this->cookieFindByName($name, $is_partial_name);

    if ($cookie === NULL) {
      return;
    }

    $subject = $is_partial_name ? sprintf('A cookie with a name containing "%s"', $name) : sprintf('The cookie "%s"', $name);

    if ($value === NULL) {
      throw new ExpectationException(sprintf('%s was set, but it should not be.', $subject), $this->getSession()->getDriver());
    }

    if ($is_partial_value && str_contains((string) $cookie['value'], $value)) {
      throw new ExpectationException(sprintf('%s was set with the value "%s", but it should not contain "%s".', $subject, $this->cookieFormatValue((string) $cookie['value']), $value), $this->getSession()->getDriver());
    }

    if (!$is_partial_value && $cookie['value'] === $value) {
      throw new ExpectationException(sprintf('%s was set with the value "%s", but it should not be "%s".', $subject, $this->cookieFormatValue((string) $cookie['value']), $value), $this->getSession()->getDriver());
    }
  }

  /**
   * Find a cookie by exact or partial name.
   *
   * @param string $name
   *   The name of the cookie.
   * @param bool $is_partial
   *   Whether to search for a partial name.
   *
   * @return array<string, mixed>|null
   *   The cookie or NULL if not found.
   */
  public function cookieFindByName(string $name, bool $is_partial = FALSE): ?array {
    $cookies = $this->cookieGetAll();

    foreach ($cookies as $cookie) {
      if ($is_partial) {
        if (str_contains((string) $cookie['name'], $name)) {
          return $cookie;
        }
      }
      elseif ($cookie['name'] === $name) {
        return $cookie;
      }
    }

    return NULL;
  }

  /**
   * Format a cookie value for a failure message.
   *
   * A value longer than 16 characters can be a session id, so only its start
   * and its length are shown.
   */
  protected function cookieFormatValue(string $value): string {
    $length = mb_strlen($value, 'UTF-8');

    return $length > 16 ? sprintf('%s... (%d characters)', mb_substr($value, 0, 4, 'UTF-8'), $length) : $value;
  }

  /**
   * Get all cookies.
   *
   * @return array<int, array<string, mixed>>
   *   An array of cookies.
   */
  public function cookieGetAll(): array {
    $cookies = $this->browserDriverFor(CookieCapabilityInterface::class)->cookieGetAll();

    // The capability returns URL-encoded values, so each value is decoded to
    // its literal form.
    foreach ($cookies as &$cookie) {
      $cookie['value'] = rawurldecode($cookie['value']);
    }

    return $cookies;
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function cookieConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: 'If `TRUE`, removes the cookies a scenario set after it ends. If `FALSE`, only the reset of the browser session between scenarios removes cookies.'),
    ];
  }

}
