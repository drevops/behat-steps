<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Output;

/**
 * Makes text that quotes the site under test safe to print to the run output.
 */
final class OutputSanitizer {

  /**
   * The text that replaces a redacted secret.
   */
  public const string REDACTED = '***';

  /**
   * Returns the text without control characters and embedded secrets.
   *
   * - The credentials in an HTTP URL are removed.
   * - Credentials cut short by an ellipsis are redacted.
   * - The hash of a one-time login link is redacted.
   *
   * The slashes of a URL can be escaped with backslashes, as JSON does.
   *
   * @param string $text
   *   The text to print.
   *
   * @return string
   *   The escaped text, without the secrets.
   */
  public static function sanitize(string $text): string {
    $text = self::normalize($text);

    // A backslash belongs to the credentials unless it escapes a slash. The
    // possessive quantifiers keep a long text within the PCRE limits.
    $text = (string) preg_replace('~(https?:(?:\\\\*+/){2})(?:(?:[^/?#\s"<>\\\\@]++|\\\\++(?!/))*+@)+~i', '$1', $text);

    // PHP and Mink end a shortened text with an ellipsis, which can remove the
    // '@' after the credentials. A bracket opens an IPv6 host. Digits up to the
    // end of the URL are a port. Digits up to the ellipsis can be a password.
    $text = (string) preg_replace('~(https?:(?:\\\\*+/){2})(?!\[)(?![^/?#\s"\'<>\\\\@:]*+:\d*+[\'),;\]])[^/?#\s"\'<>\\\\@:]*+:(?:(?!\.\.\.)[^/?#\s"<>@])*+(?=\.\.\.)~i', '$1' . self::REDACTED, $text);

    $text = (string) preg_replace('~(/user\\\\*+/reset\\\\*+/\d+\\\\*+/\d+\\\\*+/)[^/?#\s"<>\\\\]++~', '$1' . self::REDACTED, $text);

    // The markup rules add spaces, which would end the credentials early.
    return self::breakMarkup($text);
  }

  /**
   * Returns the text without what a terminal or a CI runner would act on.
   *
   * - A control character other than a line feed or a tab becomes a space.
   * - A line that a CI runner reads as a command starts with a backslash.
   * - '##[', '##vso[' and '##teamcity[' get a space, because a CI runner finds
   *   them anywhere in a line.
   * - A style tag of Behat, such as '{+failed}' or '<href=', gets a space.
   *
   * @param string $text
   *   The text to print.
   *
   * @return string
   *   The text, unchanged when it holds none of these.
   */
  public static function escape(string $text): string {
    return self::breakMarkup(self::normalize($text));
  }

  /**
   * Returns the text as valid UTF-8 without control characters.
   */
  protected static function normalize(string $text): string {
    $text = str_replace("\r\n", "\n", mb_scrub($text, 'UTF-8'));

    return (string) preg_replace('/[^\P{Cc}\n\t]+/u', ' ', $text);
  }

  /**
   * Returns the text without the markup of Behat and the commands of CI.
   */
  protected static function breakMarkup(string $text): string {
    // Behat removes its markup from the text after this method has run, so
    // break the markup before the CI commands.
    $text = (string) preg_replace(['/\{(?=[+-][a-z_-]+\})/i', '/<(?=href=)/i'], ['{ ', '< '], $text);
    $text = (string) preg_replace('/##(?=(?:vso|teamcity)?\[)/i', '# #', $text);

    return (string) preg_replace('/^([^\S\n]*)(?=::)/mu', '$1\\', $text);
  }

}
