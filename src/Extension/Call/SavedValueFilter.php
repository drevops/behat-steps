<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Extension\Call;

use Behat\Behat\Definition\Call\DefinitionCall;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Testwork\Call\Call;
use Behat\Testwork\Call\Filter\CallFilter;
use DrevOps\BehatSteps\Extension\Call\Attribute\KeepSavedValueTokens;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;

/**
 * Replaces tokens naming saved values in the arguments of a step.
 *
 * The service runs at a lower priority than Behat's own argument filter, so
 * every '#[Transform]' has run first and none of them reads a saved value.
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

    return new DefinitionCall($call->getEnvironment(), $call->getFeature(), $call->getStep(), $call->getCallee(), $arguments, $call->getErrorReportingLevel());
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
