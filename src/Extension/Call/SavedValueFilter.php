<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Call;

use Behat\Behat\Context\Environment\InitializedContextEnvironment;
use Behat\Behat\Definition\Call\DefinitionCall;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Element\NodeElement;
use Behat\MinkExtension\Context\MinkContext;
use Behat\Testwork\Call\Call;
use Behat\Testwork\Call\CallResult;
use Behat\Testwork\Call\Filter\CallFilter;
use DrevOps\BehatSteps\Extension\Call\Attribute\KeepSavedValueTokens;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;

/**
 * Replaces tokens naming saved values in the arguments of a step.
 *
 * The service runs at a lower priority than Behat's own argument filter, so
 * every '#[Transform]' has run first and none of them reads a saved value.
 *
 * The steps of this package check the saved values they receive. The steps of
 * MinkContext don't, so the filter checks those before the step runs.
 */
final readonly class SavedValueFilter implements CallFilter {

  /**
   * Constructs a SavedValueFilter.
   *
   * @param \DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface $savedValueRegistry
   *   The registry holding the running scenario's saved values.
   */
  public function __construct(
    protected SavedValueRegistryInterface $savedValueRegistry,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function supportsCall(Call $call): bool {
    return $call instanceof DefinitionCall;
  }

  /**
   * {@inheritdoc}
   *
   * @param \Behat\Testwork\Call\Call $call
   *   The call of a step.
   *
   * @return \Behat\Testwork\Call\Call
   *   The call, or a new call with the saved values in its arguments.
   */
  public function filterCall(Call $call): Call {
    if (!$call instanceof DefinitionCall) {
      return $call;
    }

    $this->savedValueRegistry->clearSubstitutions();

    if ($this->keepsTokens($call->getCallee()->getReflection())) {
      return $call;
    }

    $original = $call->getArguments();
    $arguments = array_map($this->substituteArgument(...), $original);

    if ($arguments === $original) {
      return $call;
    }

    $filtered = new DefinitionCall($call->getEnvironment(), $call->getFeature(), $call->getStep(), $call->getCallee(), $arguments, $call->getErrorReportingLevel());

    try {
      $this->validateMinkStep($filtered);
    }
    catch (\Exception $exception) {
      // Behat runs no result filter when a call filter throws.
      (new FailureMessageFilter())->filterResult(new CallResult($filtered, NULL, $exception));

      throw $exception;
    }

    return $filtered;
  }

  /**
   * Checks the saved values in the arguments of a step of MinkContext.
   *
   * An override of a step keeps the position of each parameter, but can rename
   * it, so the arguments are read by position.
   */
  protected function validateMinkStep(DefinitionCall $call): void {
    $method = $call->getCallee()->getReflection();

    if (!$method instanceof \ReflectionMethod || !is_a($method->class, MinkContext::class, TRUE)) {
      return;
    }

    $arguments = array_values($call->getArguments());

    if ($method->getName() === 'attachFileToField' && is_string($arguments[1] ?? NULL)) {
      (new SavedValueValidator($this->savedValueRegistry))->requireRelativePath($arguments[1], 'the file path');
      $this->validateAttachedFile($call, $arguments[1]);
    }
    elseif ($method->getName() === 'fillField' && is_string($arguments[0] ?? NULL)) {
      $this->validateField($call, $arguments[0], self::collectStrings($arguments[1] ?? NULL));
    }
    elseif ($method->getName() === 'fillFields' && ($arguments[0] ?? NULL) instanceof TableNode) {
      foreach ($arguments[0]->getRowsHash() as $field => $value) {
        $this->validateField($call, (string) $field, (array) $value);
      }
    }
  }

  /**
   * Requires a path that a saved value starts to name a fixture.
   *
   * MinkContext attaches a file that is not in the 'files_path' directory
   * from the working directory.
   *
   * @param \Behat\Behat\Definition\Call\DefinitionCall $call
   *   The call of the step.
   * @param string $path
   *   The path, as the step received it.
   *
   * @throws \RuntimeException
   *   When the path names no file in the 'files_path' directory.
   */
  protected function validateAttachedFile(DefinitionCall $call, string $path): void {
    $environment = $call->getEnvironment();

    if (!$environment instanceof InitializedContextEnvironment || !(new SavedValueValidator($this->savedValueRegistry))->startsPath($path)) {
      return;
    }

    foreach ($environment->getContexts() as $context) {
      if (!$context instanceof MinkContext) {
        continue;
      }

      $files_path = (string) $context->getMinkParameter('files_path');
      $directory = $files_path === '' ? FALSE : realpath($files_path);
      $file = $directory === FALSE ? FALSE : realpath($directory . '/' . $path);

      if ($file === FALSE || !is_file($file) || !str_starts_with($file, rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
        throw new \RuntimeException(sprintf('The file "%s" is not in the directory that the Mink "files_path" parameter names. When a saved value starts a file path, the file has to be there.', $path));
      }

      return;
    }
  }

  /**
   * Requires a field that takes a saved value to be no file input.
   *
   * The step itself reports a field missing from the page.
   *
   * @param \Behat\Behat\Definition\Call\DefinitionCall $call
   *   The call of the step.
   * @param string $field
   *   The field, as the step received it.
   * @param array<array-key, string> $values
   *   The strings that make up the value.
   */
  protected function validateField(DefinitionCall $call, string $field, array $values): void {
    $validator = new SavedValueValidator($this->savedValueRegistry);
    $values = array_filter($values, $validator->hasSavedValue(...));
    $environment = $call->getEnvironment();

    if ($values === [] || !$environment instanceof InitializedContextEnvironment) {
      return;
    }

    foreach ($environment->getContexts() as $context) {
      if (!$context instanceof MinkContext) {
        continue;
      }

      $session = $context->getSession();
      // MinkContext unescapes the quotes of a field name the same way.
      $element = $session->getPage()->findField(str_replace('\\"', '"', $field));

      foreach ($values as $value) {
        if ($element instanceof NodeElement) {
          $validator->requireTextInput($element, $value, $session->getDriver());
        }
        else {
          $validator->requireTypedText($value, $session->getDriver());
        }
      }

      return;
    }
  }

  /**
   * Returns the strings substituted 1 by 1 in an argument.
   *
   * @return array<int, string>
   *   The string itself, the lines of a multi-line text or the cells of a
   *   table.
   */
  public static function collectStrings(mixed $argument): array {
    return match (TRUE) {
      is_string($argument) => [$argument],
      $argument instanceof PyStringNode => array_values($argument->getStrings()),
      $argument instanceof TableNode => array_merge(...array_values($argument->getTable())),
      default => [],
    };
  }

  /**
   * Whether a step receives its tokens as written.
   *
   * PHP does not inherit the attributes of a method, so an override of a step
   * takes the attribute from the method it replaces.
   */
  protected function keepsTokens(\ReflectionFunctionAbstract $callee): bool {
    if ($callee->getAttributes(KeepSavedValueTokens::class) !== []) {
      return TRUE;
    }

    if (!$callee instanceof \ReflectionMethod) {
      return FALSE;
    }

    $class = $callee->getDeclaringClass();
    $sources = array_filter([...array_values($class->getTraits()), $class->getParentClass()]);

    foreach ($sources as $source) {
      if ($source->hasMethod($callee->getName()) && $this->keepsTokens($source->getMethod($callee->getName()))) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Replaces the tokens in 1 argument.
   *
   * @param mixed $argument
   *   The argument, after every transform has run.
   *
   * @return mixed
   *   The argument itself when it holds no token naming a saved value.
   */
  protected function substituteArgument(mixed $argument): mixed {
    if (is_string($argument)) {
      return $this->savedValueRegistry->substitute($argument);
    }

    if ($argument instanceof TableNode) {
      $table = $argument->getTable();
      $substituted = array_map(fn(array $row): array => array_map($this->savedValueRegistry->substitute(...), $row), $table);

      return $substituted === $table ? $argument : new TableNode($substituted);
    }

    if ($argument instanceof PyStringNode) {
      $strings = $argument->getStrings();
      $substituted = array_map($this->savedValueRegistry->substitute(...), $strings);

      return $substituted === $strings ? $argument : new PyStringNode($substituted, $argument->getLine());
    }

    return $argument;
  }

}
