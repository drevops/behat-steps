<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Helper\Web;

/**
 * Finds the "robots.txt" rule that applies to a path, as RFC 9309 defines it.
 *
 * @see https://www.rfc-editor.org/rfc/rfc9309
 */
trait RobotsTrait {

  /**
   * Find the "robots.txt" rule that applies to a path for a crawler.
   *
   * The groups naming the crawler apply, case-insensitively, and the `*`
   * groups when none does. The longest matching rule wins, and an `Allow` rule
   * wins over a `Disallow` rule of the same length. No rule applies to
   * `/robots.txt`, which every crawler may fetch.
   *
   * @param string $content
   *   The content of the "robots.txt" file.
   * @param string $name
   *   The product token of the crawler, such as `Googlebot`.
   * @param string $path
   *   The path with its query string.
   *
   * @return array{is_allowed: bool, pattern: string}|null
   *   Whether the rule allows the path and the path pattern it carries, or
   *   NULL when no rule applies, so the crawler may fetch the path.
   */
  public function robotsFindRule(string $content, string $name, string $path): ?array {
    if (explode('?', $path)[0] === '/robots.txt') {
      return NULL;
    }

    // `*` and `$` are special in a pattern only, where the encoded form stands
    // for the character itself.
    $path = strtr($this->robotsNormalizePath($path), ['*' => '%2A', '$' => '%24']);
    $match = NULL;
    $match_length = 0;

    foreach ($this->robotsParseRules($content, $name) as $rule) {
      $pattern = $this->robotsNormalizePath($rule['pattern']);
      $length = strlen($pattern);

      // A `$` before the end of a pattern is an ordinary character.
      if (!$this->robotsIsMatch((string) preg_replace('/\$(?!\z)/', '%24', $pattern), $path)) {
        continue;
      }

      if ($length > $match_length || ($length === $match_length && $rule['is_allowed'])) {
        $match = $rule;
        $match_length = $length;
      }
    }

    return $match;
  }

  /**
   * Parse the rules that apply to a crawler.
   *
   * @param string $content
   *   The content of the "robots.txt" file.
   * @param string $name
   *   The product token of the crawler.
   *
   * @return array<int, array{is_allowed: bool, pattern: string}>
   *   The rules of every group naming the crawler, or of every `*` group when
   *   no group names it.
   */
  protected function robotsParseRules(string $content, string $name): array {
    $name = strtolower($name);
    $rules = [];
    $agents = [];
    $is_group_open = FALSE;

    foreach (preg_split('/\r\n|\r|\n/', $content) ?: [] as $line) {
      $line = preg_replace('/^\xEF\xBB\xBF|#.*$/', '', $line) ?? '';
      $parts = array_map(trim(...), explode(':', $line, 2));
      $field = strtolower($parts[0]);
      $value = $parts[1] ?? '';

      if ($field === 'user-agent') {
        // Consecutive user agent lines share the rules that follow them.
        $agents = $is_group_open ? $agents : [];
        $is_group_open = TRUE;

        // A version after the product token, as in "ExampleBot/2.1", is not
        // part of the name.
        $agent = strtolower((string) preg_replace('/[\/\s].*$/', '', $value));

        // Rules are stored once per agent, so a file naming many agents would
        // multiply them.
        if ($agent === $name || $agent === '*') {
          $agents[] = $agent;
          $rules[$agent] ??= [];
        }

        continue;
      }

      if ($field !== 'allow' && $field !== 'disallow') {
        continue;
      }

      $is_group_open = FALSE;

      // A rule without a path, as in "Disallow:", matches nothing.
      if ($value === '') {
        continue;
      }

      foreach (array_unique($agents) as $agent) {
        $rules[$agent][] = ['is_allowed' => $field === 'allow', 'pattern' => $value];
      }
    }

    return $rules[$name] ?? $rules['*'] ?? [];
  }

  /**
   * Check whether a rule's path pattern matches a path.
   *
   * A pattern matches from the start of the path. `*` stands for any
   * characters, and a `$` at the end anchors the pattern to the end of the
   * path.
   *
   * @param string $pattern
   *   The normalized path pattern.
   * @param string $path
   *   The normalized path with its query string.
   *
   * @return bool
   *   TRUE when the pattern matches the path.
   */
  protected function robotsIsMatch(string $pattern, string $path): bool {
    $is_anchored = str_ends_with($pattern, '$');
    $segments = explode('*', $is_anchored ? substr($pattern, 0, -1) : $pattern);
    $first = array_shift($segments);

    if (!str_starts_with($path, $first)) {
      return FALSE;
    }

    $offset = strlen($first);

    if ($segments === []) {
      return !$is_anchored || $offset === strlen($path);
    }

    $last = $is_anchored ? array_pop($segments) : '';

    foreach ($segments as $segment) {
      $position = strpos($path, $segment, $offset);

      if ($position === FALSE) {
        return FALSE;
      }

      $offset = $position + strlen($segment);
    }

    return str_ends_with(substr($path, $offset), $last);
  }

  /**
   * Normalize the percent-encoding of a path or a path pattern.
   *
   * A character outside ASCII is encoded, an encoded unreserved character is
   * decoded, and any other encoded character takes uppercase digits.
   *
   * @param string $path
   *   The path or the path pattern.
   *
   * @return string
   *   The normalized path.
   */
  protected function robotsNormalizePath(string $path): string {
    $path = (string) preg_replace_callback('/[\x80-\xFF]/', static fn(array $matches): string => rawurlencode($matches[0]), $path);

    return (string) preg_replace_callback('/%[0-9a-f]{2}/i', static function (array $matches): string {
      $character = rawurldecode($matches[0]);

      return preg_match('/^[a-z0-9._~-]$/i', $character) === 1 ? $character : strtoupper($matches[0]);
    }, $path);
  }

}
