<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Registry;

/**
 * Holds the values the running scenario saved.
 *
 * @see \DrevOps\BehatSteps\Extension\Listener\BackendListener
 * @see \DrevOps\BehatSteps\Extension\Call\SavedValueFilter
 */
final class SavedValueRegistry implements SavedValueOriginInterface, SavedValueRegistryInterface {

  /**
   * Matches 1 '{{ name }}' token, capturing the whole token.
   */
  protected const string TOKEN_REGEX = '/(\{\{[^{}\r\n]+\}\})/';

  /**
   * Saved values, keyed by name.
   *
   * @var array<array-key, string>
   */
  protected array $values = [];

  /**
   * What defines each reserved name, keyed by name.
   *
   * @var array<array-key, string>
   */
  protected array $reserved = [];

  /**
   * The pieces of every string that holds a saved value, keyed by the string.
   *
   * @var array<array-key, array<int, array{text: string, value: string|null}>>
   */
  protected array $substitutions = [];

  /**
   * The strings substitute() returned unchanged, as keys.
   *
   * @var array<array-key, true>
   */
  protected array $writtenTexts = [];

  /**
   * The written texts of every step of the scenario, as keys.
   *
   * @var array<array-key, true>
   */
  protected array $scenarioWrittenTexts = [];

  /**
   * Every saved value of the scenario and every string with one, as keys.
   *
   * @var array<array-key, true>
   */
  protected array $scenarioSavedTexts = [];

  /**
   * The strings keepTextOrigin() found to hold a saved value, as keys.
   *
   * @var array<array-key, true>
   */
  protected array $keptTexts = [];

  /**
   * The kept texts of earlier scenarios, as keys.
   *
   * A user can outlive the scenario that created it.
   *
   * @var array<array-key, true>
   */
  protected array $earlierTexts = [];

  /**
   * {@inheritdoc}
   */
  public function set(string $name, string $value): void {
    $name = trim($name);

    if (preg_match('/^[^{}\r\n]+\z/', $name) !== 1) {
      throw new \RuntimeException(sprintf('The name of a saved value must not be empty or contain a brace or a line break, but "%s" was given.', $name));
    }

    if (isset($this->reserved[$name])) {
      throw $this->createReservedException($name, $this->reserved[$name]);
    }

    $this->values[$name] = $value;
    $this->scenarioSavedTexts[$value] = TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function has(string $name): bool {
    return isset($this->values[trim($name)]);
  }

  /**
   * {@inheritdoc}
   */
  public function reserve(array $names, string $source): void {
    foreach ($names as $name) {
      $name = trim($name);

      if (isset($this->values[$name])) {
        throw $this->createReservedException($name, $source);
      }

      $this->reserved[$name] = $source;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function substitute(string $text): string {
    $pieces = $this->split($text);
    $result = implode('', array_map(static fn(array $piece): string => $piece['value'] ?? $piece['text'], $pieces));

    if (array_filter(array_column($pieces, 'value'), is_string(...)) !== []) {
      // 2 arguments of a step can end up as the same text with different
      // parts of it saved, so none of that text counts as written.
      $describe = static fn(array $piece): array => [$piece['value'] ?? $piece['text'], $piece['value'] !== NULL];
      $is_ambiguous = isset($this->substitutions[$result]) && array_map($describe, $this->substitutions[$result]) !== array_map($describe, $pieces);
      $this->substitutions[$result] = $is_ambiguous ? [['text' => $text, 'value' => $result]] : $pieces;
      $this->scenarioSavedTexts[$result] = TRUE;
    }
    else {
      $this->addWrittenText($result);
      // MinkContext unescapes the quotes of a value before it fills a field.
      $this->addWrittenText(str_replace('\\"', '"', $result));
    }

    return $result;
  }

  /**
   * {@inheritdoc}
   */
  public function getPieces(string $text): ?array {
    return $this->substitutions[$text] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function mayHoldSavedValue(string $text): bool {
    return $text !== '' && $this->substitutions !== [] && (isset($this->substitutions[$text]) || !isset($this->writtenTexts[$text]));
  }

  /**
   * {@inheritdoc}
   */
  public function mayHoldSavedValueOfScenario(string $text): bool {
    if ($text === '') {
      return FALSE;
    }

    if (isset($this->keptTexts[$text]) || isset($this->substitutions[$text])) {
      return TRUE;
    }

    if (isset($this->scenarioWrittenTexts[$text])) {
      return FALSE;
    }

    return $this->mayHoldSavedValue($text) || isset($this->scenarioSavedTexts[$text]) || isset($this->earlierTexts[$text]);
  }

  /**
   * {@inheritdoc}
   */
  public function addWrittenText(string $text): void {
    $this->writtenTexts[$text] = TRUE;
    $this->scenarioWrittenTexts[$text] = TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function keepTextOrigin(string $text): void {
    if ($this->mayHoldSavedValue($text)) {
      $this->keptTexts[$text] = TRUE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function clearSubstitutions(): void {
    $this->substitutions = [];
    $this->writtenTexts = [];
  }

  /**
   * {@inheritdoc}
   */
  public function split(string $text): array {
    $pieces = [];

    // A capturing split alternates literal text and tokens.
    foreach (preg_split(self::TOKEN_REGEX, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text] as $index => $piece) {
      $value = $index % 2 === 1 ? $this->values[trim(substr($piece, 2, -2))] ?? NULL : NULL;
      $pieces[] = ['text' => $piece, 'value' => $value];
    }

    return $pieces;
  }

  /**
   * {@inheritdoc}
   */
  public function clear(): void {
    $this->values = [];
    $this->reserved = [];
    $this->scenarioWrittenTexts = [];
    $this->scenarioSavedTexts = [];
    $this->earlierTexts += $this->keptTexts;
    $this->keptTexts = [];
    $this->clearSubstitutions();
  }

  /**
   * Create the exception for a value saved under a reserved name.
   */
  protected function createReservedException(string $name, string $source): \RuntimeException {
    return new \RuntimeException(sprintf('The value cannot be saved as "%s", because %s already defines that name. Save it under another name.', $name, $source));
  }

}
