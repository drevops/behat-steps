<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Output;

/**
 * The code a failure came from.
 */
final class FailureOrigin {

  /**
   * Whether this package raised the exception or called the code that did.
   *
   * A failure of a project's own step can hold terminal colors on purpose, so
   * its text is not sanitized.
   *
   * @param \Exception $exception
   *   The exception a step, hook or transform raised.
   */
  public static function isPackage(\Exception $exception): bool {
    $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;

    return array_any([$exception->getFile(), ...array_column($exception->getTrace(), 'file')], static fn(string $file): bool => str_starts_with($file, $directory));
  }

}
