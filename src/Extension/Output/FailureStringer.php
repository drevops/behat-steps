<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Output;

use Behat\Testwork\Exception\ExceptionPresenter;
use Behat\Testwork\Exception\Stringer\ExceptionStringer;
use Behat\Testwork\PathOptions\Printer\ConfigurablePathPrinter;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Sanitizes the text Behat prints for a failure raised through this package.
 *
 * At a high verbosity the text holds more than the message: an excerpt of the
 * page, the messages of the previous exceptions and the arguments of the trace.
 */
final class FailureStringer implements ExceptionStringer {

  /**
   * Builds the text in Behat's own format, with the paths unchanged.
   */
  protected ExceptionPresenter $presenter;

  public function __construct() {
    // Behat shortens and links the paths in the text a stringer returns.
    $this->presenter = new ExceptionPresenter(defaultVerbosity: OutputInterface::VERBOSITY_NORMAL, configurablePathPrinter: new ConfigurablePathPrinter('', printAbsolutePaths: TRUE));
  }

  /**
   * {@inheritdoc}
   */
  public function supportsException(\Exception $exception): bool {
    return FailureOrigin::isPackage($exception);
  }

  /**
   * {@inheritdoc}
   *
   * @param \Exception $exception
   *   The exception to print.
   * @param int $verbosity
   *   The verbosity of the run.
   */
  public function stringException(\Exception $exception, $verbosity): string {
    return OutputSanitizer::sanitize($this->presenter->presentException($exception, $verbosity));
  }

}
