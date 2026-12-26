<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Http;

/**
 * Reads the origin and the credentials of an HTTP URL.
 */
final class SiteUrl {

  /**
   * Finds the origin of a URL: its scheme, host and port.
   *
   * @param string $url
   *   The absolute URL. A URL without a scheme is read as an HTTP one.
   *
   * @return string|null
   *   The origin in lowercase, without credentials or a default port, or NULL
   *   when the URL names no host.
   */
  public static function findOrigin(string $url): ?string {
    $parts = parse_url($url);

    if (!is_array($parts) || !isset($parts['host']) || $parts['host'] === '') {
      return NULL;
    }

    $scheme = strtolower($parts['scheme'] ?? 'http');
    $default_port = $scheme === 'https' ? 443 : 80;
    $port = isset($parts['port']) && $parts['port'] !== $default_port ? ':' . $parts['port'] : '';

    return $scheme . '://' . strtolower($parts['host']) . $port;
  }

  /**
   * Finds the credentials in a URL.
   *
   * @param string $url
   *   The absolute URL, as in 'https://user:pass@example.com'.
   *
   * @return array{username: string, password: string}|null
   *   The decoded credentials, or NULL when the URL carries no username.
   */
  public static function findCredentials(string $url): ?array {
    $name = parse_url($url, PHP_URL_USER);

    if (!is_string($name) || $name === '') {
      return NULL;
    }

    $pass = parse_url($url, PHP_URL_PASS);

    return [
      // Userinfo is RFC 3986 encoded, where '+' is a literal plus and a space
      // is '%20'. 'urldecode()' would turn a literal '+' into a space, so
      // 'rawurldecode()' is used.
      'username' => rawurldecode($name),
      'password' => is_string($pass) ? rawurldecode($pass) : '',
    ];
  }

  /**
   * Removes the credentials from a URL.
   *
   * @param string $url
   *   The URL, absolute or without a scheme, as in '//example.com/page'.
   *
   * @return string
   *   The URL without credentials, otherwise unchanged.
   */
  public static function removeCredentials(string $url): string {
    return (string) preg_replace('~^((?:https?:)?//)[^/?#]*@~i', '$1', $url);
  }

}
