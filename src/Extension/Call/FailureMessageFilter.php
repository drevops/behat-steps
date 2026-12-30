<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Call;

use Behat\Behat\Definition\Call\DefinitionCall;
use Behat\MinkExtension\Context\MinkContext;
use Behat\Testwork\Call\Call;
use Behat\Testwork\Call\CallResult;
use Behat\Testwork\Call\Filter\ResultFilter;
use DrevOps\BehatSteps\Extension\Output\FailureOrigin;
use DrevOps\BehatSteps\Extension\Output\OutputSanitizer;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;

/**
 * Sanitizes the message of a failure raised through this package.
 *
 * A failure message can quote the page, a response or a stored value. Behat
 * passes the result of every step, hook and transform through this filter
 * before a formatter prints it.
 *
 * A step of MinkContext raises its failure outside this package, but its
 * message can quote a saved value, so that failure is sanitized as well.
 */
final readonly class FailureMessageFilter implements ResultFilter {

  /**
   * Constructs a FailureMessageFilter.
   *
   * @param \DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface|null $savedValueRegistry
   *   The registry that substituted the arguments of the running step, or NULL
   *   to leave out the failures of MinkContext.
   */
  public function __construct(protected ?SavedValueRegistryInterface $savedValueRegistry = NULL) {}

  /**
   * {@inheritdoc}
   */
  public function supportsResult(CallResult $result): bool {
    $exception = $result->getException();

    return $exception instanceof \Exception && (FailureOrigin::isPackage($exception) || $this->isMinkStepWithSavedValue($result->getCall()));
  }

  /**
   * Whether a call is a step of MinkContext that received a saved value.
   */
  protected function isMinkStepWithSavedValue(Call $call): bool {
    if (!$this->savedValueRegistry instanceof SavedValueRegistryInterface || !$call instanceof DefinitionCall) {
      return FALSE;
    }

    $method = $call->getCallee()->getReflection();

    if (!$method instanceof \ReflectionMethod || !is_a($method->class, MinkContext::class, TRUE)) {
      return FALSE;
    }

    foreach ($call->getArguments() as $argument) {
      foreach (SavedValueFilter::collectStrings($argument) as $text) {
        if ($this->savedValueRegistry->getPieces($text) !== NULL) {
          return TRUE;
        }
      }
    }

    return FALSE;
  }

  /**
   * {@inheritdoc}
   *
   * The exception keeps its instance, type and trace, and only its message
   * changes.
   */
  public function filterResult(CallResult $result): CallResult {
    $exception = $result->getException();

    if (!$exception instanceof \Exception) {
      return $result;
    }

    $message = OutputSanitizer::sanitize($exception->getMessage());

    if ($message !== $exception->getMessage()) {
      (new \ReflectionProperty(\Exception::class, 'message'))->setValue($exception, $message);
    }

    return $result;
  }

}
