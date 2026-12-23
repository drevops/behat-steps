<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Transformation\Transform;
use DrevOps\BehatSteps\Extension\Config\Option;
use DrevOps\BehatSteps\Steps\Helper\Web\SavedValueTrait;
use DrevOps\BehatSteps\Steps\Helper\Web\TokenTrait;

/**
 * Replace `{{ Key }}` tokens in step arguments and table cells.
 *
 * - Resolve a token against the `mapping.groups` option.
 * - Fail the step when a key is not mapped and no step has saved a value
 *   under it.
 *
 * Whitespace inside the braces is ignored, so `{{ Key }}` and `{{Key}}`
 * resolve identically. Keys are unique across groups, so the group a key was
 * declared in does not take part in the lookup.
 *
 * The transform matches the token's braces rather than a placeholder name, so
 * 1 map covers every string argument without the step opting in.
 *
 * The steps that save a value, such as `I save the value of the field :field as
 * :name`, define tokens of the same shape for the rest of the scenario. They
 * can't save under a configured key, unless the scenario skips this trait.
 *
 * Operates on Gherkin text alone: no Mink session and no backend, so the trait
 * works in any suite.
 *
 * Skip processing with tag: `@behat-steps-skip:MappingTrait`.
 *
 * @title Mapped values
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait MappingTrait {

  use SavedValueTrait;
  use TokenTrait;

  /**
   * Matches 1 `{{ Key }}` token, capturing the still-untrimmed key.
   */
  protected const string MAPPING_TOKEN_REGEX = '#\{\{(.+?)\}\}#';

  /**
   * Whether token replacement is active for the current scenario.
   */
  protected bool $mappingEnabled = TRUE;

  /**
   * Resolves whether the current scenario replaces tokens, and reserves keys.
   *
   * A transform receives no scope, so the resolution happens here and the
   * transforms read the result.
   */
  #[BeforeScenario]
  public function mappingBeforeScenario(BeforeScenarioScope $scope): void {
    $this->mappingEnabled = !$this->skipTag(__TRAIT__, $scope);

    if ($this->mappingEnabled) {
      $this->savedValueGetRegistry()->reserve($this->mappingGetKeys(), 'the "mapping.groups" option');
    }
  }

  /**
   * Replaces every mapping token inside a scalar step argument.
   *
   * @param string $argument
   *   The raw step argument.
   *
   * @return string
   *   The argument with every mapping token resolved.
   */
  #[Transform('#(.*\{\{.+?\}\}.*)#')]
  public function mappingTransformValue(string $argument): string {
    if (!$this->mappingEnabled) {
      return $argument;
    }

    return $this->mappingSubstitute($argument);
  }

  /**
   * Replaces every mapping token inside a table's cells.
   *
   * @param \Behat\Gherkin\Node\TableNode $table
   *   The raw table argument.
   *
   * @return \Behat\Gherkin\Node\TableNode
   *   A new table with every cell's mapping tokens resolved.
   */
  #[Transform('table:*')]
  public function mappingTransformTable(TableNode $table): TableNode {
    if (!$this->mappingEnabled) {
      return $table;
    }

    return $this->tokenReplaceInTable($table, $this->mappingSubstitute(...));
  }

  /**
   * Substitutes every mapping token found in a single string.
   *
   * A token naming a saved value stays as written, since saved values are
   * substituted after every transform has run.
   *
   * @param string $value
   *   The string to resolve tokens in.
   *
   * @return string
   *   The string with every token replaced by its mapped value.
   */
  public function mappingSubstitute(string $value): string {
    $result = preg_replace_callback(self::MAPPING_TOKEN_REGEX, fn(array $matches): string => $this->savedValueExists($matches[1]) ? $matches[0] : $this->mappingGetValue(trim($matches[1])), $value);

    return $result ?? $value;
  }

  /**
   * Returns a mapped value by its key.
   *
   * @param string $name
   *   The mapping key.
   *
   * @return string
   *   The mapped value.
   *
   * @throws \RuntimeException
   *   When the key is not mapped.
   */
  public function mappingGetValue(string $name): string {
    $mappings = $this->mappingGetFlattened();

    if (!isset($mappings[$name])) {
      throw new \RuntimeException(sprintf('No such mapping: "%s".', $name));
    }

    return $mappings[$name];
  }

  /**
   * Return the configured mapping groups.
   *
   * @return array<array-key, mixed>
   *   Each group's key to value map, keyed by group name.
   */
  public function mappingGetGroups(): array {
    return $this->getOptionArray('mapping', 'groups');
  }

  /**
   * Collects the keys of every configured group.
   *
   * @return array<int, string>
   *   The keys, a repeated one included.
   */
  protected function mappingGetKeys(): array {
    $keys = [];

    foreach ($this->mappingGetGroups() as $entries) {
      $keys = array_merge($keys, array_map(strval(...), array_keys(is_array($entries) ? $entries : [])));
    }

    return $keys;
  }

  /**
   * Flattens the configured groups into a single key to value map.
   *
   * Groups organize the configuration and take no part in the lookup, so a
   * key in 2 groups would make its bare-key token ambiguous.
   *
   * @return array<string, string>
   *   Mapped values keyed by mapping key.
   *
   * @throws \RuntimeException
   *   When the same key appears in more than 1 group.
   */
  protected function mappingGetFlattened(): array {
    $groups = $this->mappingGetGroups();
    $flat = [];
    $origins = [];

    foreach ($groups as $group => $entries) {
      foreach (is_array($entries) ? $entries : [] as $key => $value) {
        if (isset($origins[$key])) {
          throw new \RuntimeException(sprintf('Duplicate mapping key "%s" found in groups "%s" and "%s" under "mapping.groups". Mapping keys must be unique across all groups.', $key, $origins[$key], $group));
        }

        $origins[$key] = $group;
        $flat[$key] = (string) $value;
      }
    }

    return $flat;
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function mappingConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: 'If `TRUE`, replaces `{{ Key }}` tokens in step arguments and table cells with values from `groups`, though not in multiline text. If `FALSE`, tokens stay as written.'),
      new Option('groups', default: [], description: "The values `{{ Key }}` tokens resolve to, as a map of group names to maps of keys and their values. Group names only organize the keys, so a key has to be unique across all groups, and it matches as written, case included. A token whose key no group holds fails the step, unless an earlier step of the scenario saved a value under that name. A step can't save a value under a key a group holds."),
    ];
  }

}
