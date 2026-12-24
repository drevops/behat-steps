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
   * - The hash of a one-time login link is redacted.
   *
   * @param string $text
   *   The text to print.
   *
   * @return string
   *   The escaped text, without the secrets.
   */
  public static function sanitize(string $text): string {
    $text = self::escape($text);
    $text = (string) preg_replace('~(https?://)[^/?#\s"<>]*@~i', '$1', $text);

    return (string) preg_replace('~(/user/reset/\d+/\d+/)[^/?#\s"<>]+~', '$1' . self::REDACTED, $text);
  }

  /**
   * Returns the text without what a terminal or a CI runner would act on.
   *
   * - A control character other than a line feed or a tab becomes a space.
   * - A line that a CI runner reads as a command starts with a backslash.
   * - '##[' gets a space, because a CI runner finds it anywhere in a line.
   *
   * @param string $text
   *   The text to print.
   *
   * @return string
   *   The text, unchanged when it holds none of these.
   */
  public static function escape(string $text): string {
    $text = str_replace("\r\n", "\n", mb_scrub($text, 'UTF-8'));
    $text = (string) preg_replace('/[^\P{Cc}\n\t]+/u', ' ', $text);

    $text = str_replace('##[', '# #[', $text);

    return (string) preg_replace('/^([^\S\n]*)(?=::)/mu', '$1\\', $text);
  }

}
