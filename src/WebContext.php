<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps;

use Behat\Behat\Context\Environment\ContextEnvironment;
use Behat\Hook\BeforeSuite;
use Behat\Testwork\Hook\Scope\BeforeSuiteScope;
use DrevOps\BehatSteps\Steps\Web\AccessibilityTrait;
use DrevOps\BehatSteps\Steps\Web\AccessTrait;
use DrevOps\BehatSteps\Steps\Web\AutocompleteTrait;
use DrevOps\BehatSteps\Steps\Web\BasicAuthTrait;
use DrevOps\BehatSteps\Steps\Web\BrowserTimeTrait;
use DrevOps\BehatSteps\Steps\Web\CommandTrait;
use DrevOps\BehatSteps\Steps\Web\CookieTrait;
use DrevOps\BehatSteps\Steps\Web\CsvTrait;
use DrevOps\BehatSteps\Steps\Web\DateTrait;
use DrevOps\BehatSteps\Steps\Web\DiagnosticsTrait;
use DrevOps\BehatSteps\Steps\Web\DropzoneTrait;
use DrevOps\BehatSteps\Steps\Web\ElementTrait;
use DrevOps\BehatSteps\Steps\Web\FieldTrait;
use DrevOps\BehatSteps\Steps\Web\FileDownloadTrait;
use DrevOps\BehatSteps\Steps\Web\IframeTrait;
use DrevOps\BehatSteps\Steps\Web\JavascriptTrait;
use DrevOps\BehatSteps\Steps\Web\JsonTrait;
use DrevOps\BehatSteps\Steps\Web\KeyboardTrait;
use DrevOps\BehatSteps\Steps\Web\LinkTrait;
use DrevOps\BehatSteps\Steps\Web\MappingTrait;
use DrevOps\BehatSteps\Steps\Web\MessageTrait;
use DrevOps\BehatSteps\Steps\Web\MetatagTrait;
use DrevOps\BehatSteps\Steps\Web\ModalTrait;
use DrevOps\BehatSteps\Steps\Web\PageHealthTrait;
use DrevOps\BehatSteps\Steps\Web\PathTrait;
use DrevOps\BehatSteps\Steps\Web\RandomTrait;
use DrevOps\BehatSteps\Steps\Web\RegionTrait;
use DrevOps\BehatSteps\Steps\Web\ResponseTrait;
use DrevOps\BehatSteps\Steps\Web\ResponsiveTrait;
use DrevOps\BehatSteps\Steps\Web\RestTrait;
use DrevOps\BehatSteps\Steps\Web\StorageTrait;
use DrevOps\BehatSteps\Steps\Web\TableTrait;
use DrevOps\BehatSteps\Steps\Web\WaitTrait;
use DrevOps\BehatSteps\Steps\Web\XmlTrait;

/**
 * Zero-config context carrying the whole web vocabulary.
 *
 * Extending this class is enough to write features against a web page
 * without declaring a step. It defines no steps of its own: it is
 * 'WebRawContext' plus every trait under 'Steps\Web'.
 *
 * A trait that can fail a scenario on a check the scenario did not ask for
 * carries an 'enabled' option. A project switches it off through
 * configuration rather than by composing its own context.
 *
 * 'DrupalContext' extends this class, so a context extending 'DrupalContext'
 * carries the web vocabulary too. Registering 2 classes of this chain in 1
 * suite is fatal.
 *
 * @see \DrevOps\BehatSteps\WebRawContext
 * @see \DrevOps\BehatSteps\DrupalContext
 */
class WebContext extends WebRawContext {

  use AccessibilityTrait;
  use AccessTrait;
  use AutocompleteTrait;
  use BasicAuthTrait;
  use BrowserTimeTrait;
  use CommandTrait;
  use CookieTrait;
  use CsvTrait;
  use DateTrait;
  use DiagnosticsTrait;
  use DropzoneTrait;
  use ElementTrait;
  use FieldTrait;
  use FileDownloadTrait;
  use IframeTrait;
  use JavascriptTrait;
  use JsonTrait;
  use KeyboardTrait;
  use LinkTrait;
  use MappingTrait;
  use MessageTrait;
  use MetatagTrait;
  use ModalTrait;
  use PageHealthTrait;
  use PathTrait;
  use RandomTrait;
  use RegionTrait;
  use ResponseTrait;
  use ResponsiveTrait;
  use RestTrait;
  use StorageTrait;
  use TableTrait;
  use WaitTrait;
  use XmlTrait;

  /**
   * Rejects a suite that registers more than 1 context carrying this class.
   *
   * Each registers every web trait. Behat reports that as a
   * 'RedundantStepException' naming the first step text it reached.
   *
   * The exception says nothing about the cause.
   *
   * @throws \RuntimeException
   *   When the suite registers 2 contexts that both carry this class.
   */
  #[BeforeSuite]
  public static function assertOneContext(BeforeSuiteScope $scope): void {
    $environment = $scope->getEnvironment();

    if (!$environment instanceof ContextEnvironment) {
      return;
    }

    $registered = array_values(array_filter($environment->getContextClasses(), static fn(string $class): bool => is_a($class, self::class, TRUE)));

    if (count($registered) < 2) {
      return;
    }

    $message = sprintf('The "%s" suite registers %s, which all carry the %s vocabulary, so every web step would register more than once.', $scope->getSuite()->getName(), implode(' and ', $registered), self::class);

    foreach ($registered as $class) {
      $others = array_diff($registered, [$class]);

      if (array_filter($others, static fn(string $other): bool => !is_a($class, $other, TRUE)) === []) {
        throw new \RuntimeException(sprintf('%s Keep %s, which extends every other one, and drop %s.', $message, $class, implode(' and ', $others)));
      }
    }

    throw new \RuntimeException($message . ' None of them extends every other one, so keep 1 and move the steps of the rest into it.');
  }

}
