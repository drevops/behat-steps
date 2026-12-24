<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Call;

use Behat\Testwork\Call\CallResult;
use Behat\Testwork\Call\Filter\ResultFilter;
use DrevOps\BehatSteps\Extension\Output\OutputSanitizer;

/**
 * Sanitizes the message of a failure raised through this package.
 *
 * A failure message can quote the page, a response or a stored value. Behat
 * passes the result of every step, hook and transform through this filter
 * before a formatter prints it.
 */
final class FailureMessageFilter implements ResultFilter {

  /**
   * {@inheritdoc}
   */
  public function supportsResult(CallResult $result): bool {
    $exception = $result->getException();

    return $exception instanceof \Exception && $this->isRaisedInPackage($exception);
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

  /**
   * Whether this package raised the exception or called the code that did.
   *
   * A failure of a project's own step keeps its message, which can hold
   * terminal colors on purpose.
   */
  protected function isRaisedInPackage(\Exception $exception): bool {
    $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;

    foreach ([$exception->getFile(), ...array_column($exception->getTrace(), 'file')] as $file) {
      if (str_starts_with($file, $directory)) {
        return TRUE;
      }
    }

    return FALSE;
  }

}
