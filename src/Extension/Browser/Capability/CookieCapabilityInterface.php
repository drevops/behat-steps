<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Browser\Capability;

/**
 * Capability: read, set and delete the cookies the browser is holding.
 */
interface CookieCapabilityInterface {

  /**
   * Returns every cookie the browser currently holds, 1 per name.
   *
   * Values are in wire form, as the browser stores them, so they fit
   * a 'Cookie' header as is and need decoding before an assertion.
   *
   * The security attributes come from 'cookieFindAttributes()', which also
   * reports the ones a browser driver cannot tell.
   *
   * The domain is the cookie's own, which differs from the host of the open
   * page when an iframe of another site is selected. It starts with a dot when
   * the cookie also covers subdomains.
   *
   * @return array<int, array{name: string, value: string, domain?: string, secure?: bool}>
   *   1 entry per cookie name.
   */
  public function cookieGetAll(): array;

  /**
   * Sets a cookie for the exact host of the open page, on every path.
   *
   * @param string $name
   *   The cookie name.
   * @param string $value
   *   The value in wire form, as 'cookieGetAll()' returns it.
   */
  public function cookieSet(string $name, string $value): void;

  /**
   * Deletes every cookie with a name that the open page can see.
   *
   * Does nothing when there is none.
   *
   * @param string $name
   *   The cookie name.
   */
  public function cookieDelete(string $name): void;

  /**
   * Finds the security attributes of a cookie the open page can see.
   *
   * An attribute is NULL when the browser driver cannot tell whether the
   * cookie has it. 'SameSite' is an empty string when the cookie has none.
   *
   * @param string $name
   *   The cookie name.
   *
   * @return array{Secure: bool|null, HttpOnly: bool|null, SameSite: string|null}|null
   *   The attributes, or NULL when there is no such cookie.
   */
  public function cookieFindAttributes(string $name): ?array;

}
