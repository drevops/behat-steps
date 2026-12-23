<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Extension\Context\Initializer;

use Behat\Behat\Context\Context;
use DrevOps\BehatSteps\Backend\Experimental\ExperimentalAwareInterface;
use DrevOps\BehatSteps\Backend\Experimental\ExperimentalRegistry;
use DrevOps\BehatSteps\Extension\Auth\AuthenticatorInterface;
use DrevOps\BehatSteps\Extension\Auth\BasicAuthenticatorInterface;
use DrevOps\BehatSteps\Extension\Config\TraitOptionResolverFactoryInterface;
use DrevOps\BehatSteps\Extension\Context\BackendAwareInterface;
use DrevOps\BehatSteps\Extension\Context\Initializer\BackendAwareInitializer;
use DrevOps\BehatSteps\Extension\Context\ParametersAwareInterface;
use DrevOps\BehatSteps\Extension\Context\SavedValueAwareInterface;
use DrevOps\BehatSteps\Extension\Context\UserAwareInterface;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactoryInterface;
use DrevOps\BehatSteps\Extension\Registry\BackendRegistryInterface;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistry;
use DrevOps\BehatSteps\Extension\Registry\SavedValueRegistryInterface;
use DrevOps\BehatSteps\Extension\Registry\UserRegistryInterface;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests which collaborators a context receives, by the interfaces it declares.
 */
#[CoversClass(BackendAwareInitializer::class)]
class BackendAwareInitializerTest extends UnitTestCase {

  /**
   * Parameters the initializer is constructed with.
   */
  protected const PARAMETERS = ['backends' => ['drush']];

  public function testPlainContextIsLeftAlone(): void {
    $context = $this->createMock(Context::class);

    $this->createInitializer()->initializeContext($context);

    $this->assertInstanceOf(Context::class, $context);
  }

  public function testParametersAwareContextReceivesOnlyParameters(): void {
    /** @var \Behat\Behat\Context\Context&\DrevOps\BehatSteps\Extension\Context\ParametersAwareInterface&\PHPUnit\Framework\MockObject\MockObject $context */
    $context = $this->createMockForIntersectionOfInterfaces([Context::class, ParametersAwareInterface::class]);
    $context->expects($this->once())->method('setParameters')->with(static::PARAMETERS);

    $this->createInitializer()->initializeContext($context);
  }

  public function testBackendAwareContextReceivesEveryCollaborator(): void {
    $backend_registry = $this->createMock(BackendRegistryInterface::class);
    $dispatcher = $this->createHookDispatcher();
    $basic_authenticator = $this->createMock(BasicAuthenticatorInterface::class);
    $resolver_factory = $this->createMock(TraitOptionResolverFactoryInterface::class);
    $http_client_factory = $this->createMock(HttpClientFactoryInterface::class);

    $context = $this->createMock(BackendAwareInterface::class);
    $context->expects($this->once())->method('setParameters')->with(static::PARAMETERS);
    $context->expects($this->once())->method('setBackendRegistry')->with($backend_registry);
    $context->expects($this->once())->method('setHookDispatcher')->with($dispatcher);
    $context->expects($this->once())->method('setBasicAuthenticator')->with($basic_authenticator);
    $context->expects($this->once())->method('setHttpClientFactory')->with($http_client_factory);
    $context->expects($this->once())->method('setOptionResolverFactory')->with($resolver_factory);

    $initializer = new BackendAwareInitializer($backend_registry, static::PARAMETERS, $dispatcher, $basic_authenticator, $this->createMock(AuthenticatorInterface::class), $this->createMock(UserRegistryInterface::class), $resolver_factory, $http_client_factory);
    $initializer->initializeContext($context);
  }

  public function testUserAwareContextReceivesTheUserRegistryAndAuthenticator(): void {
    $user_registry = $this->createMock(UserRegistryInterface::class);
    $authenticator = $this->createMock(AuthenticatorInterface::class);

    $context = $this->createMock(UserAwareInterface::class);
    $context->expects($this->once())->method('authSetUserRegistry')->with($user_registry);
    $context->expects($this->once())->method('authSetAuthenticator')->with($authenticator);

    $initializer = new BackendAwareInitializer(
      $this->createMock(BackendRegistryInterface::class),
      static::PARAMETERS,
      $this->createHookDispatcher(),
      $this->createMock(BasicAuthenticatorInterface::class),
      $authenticator,
      $user_registry,
      $this->createMock(TraitOptionResolverFactoryInterface::class),
      $this->createMock(HttpClientFactoryInterface::class),
    );

    $initializer->initializeContext($context);
  }

  public function testExperimentalAwareContextReceivesTheExperimentalRegistry(): void {
    $experimental_registry = new ExperimentalRegistry();

    /** @var \Behat\Behat\Context\Context&\DrevOps\BehatSteps\Backend\Experimental\ExperimentalAwareInterface&\PHPUnit\Framework\MockObject\MockObject $context */
    $context = $this->createMockForIntersectionOfInterfaces([Context::class, ExperimentalAwareInterface::class]);
    $context->expects($this->once())->method('setExperimentalRegistry')->with($experimental_registry);

    $this->createInitializer($experimental_registry)->initializeContext($context);
  }

  public function testExperimentalAwareContextIsLeftAloneWithoutRegistry(): void {
    /** @var \Behat\Behat\Context\Context&\DrevOps\BehatSteps\Backend\Experimental\ExperimentalAwareInterface&\PHPUnit\Framework\MockObject\MockObject $context */
    $context = $this->createMockForIntersectionOfInterfaces([Context::class, ExperimentalAwareInterface::class]);
    $context->expects($this->never())->method('setExperimentalRegistry');

    $this->createInitializer()->initializeContext($context);
  }

  public function testEverySavedValueAwareContextReceivesTheInjectedRegistry(): void {
    $registry = $this->createMock(SavedValueRegistryInterface::class);
    $received = [];
    $initializer = $this->createInitializer(saved_value_registry: $registry);

    foreach (range(1, 2) as $ignored) {
      $context = $this->createMock(SavedValueAwareInterface::class);
      $context->expects($this->once())->method('savedValueSetRegistry')->willReturnCallback(static function (SavedValueRegistryInterface $registry) use (&$received): void {
        $received[] = $registry;
      });

      $initializer->initializeContext($context);
    }

    $this->assertCount(2, $received);
    $this->assertSame($registry, $received[0]);
    $this->assertSame($registry, $received[1]);
  }

  /**
   * Builds an initializer over stubbed collaborators.
   */
  protected function createInitializer(?ExperimentalRegistry $experimental_registry = NULL, SavedValueRegistryInterface $saved_value_registry = new SavedValueRegistry()): BackendAwareInitializer {
    return new BackendAwareInitializer(
      $this->createMock(BackendRegistryInterface::class),
      static::PARAMETERS,
      $this->createHookDispatcher(),
      $this->createMock(BasicAuthenticatorInterface::class),
      $this->createMock(AuthenticatorInterface::class),
      $this->createMock(UserRegistryInterface::class),
      $this->createMock(TraitOptionResolverFactoryInterface::class),
      $this->createMock(HttpClientFactoryInterface::class),
      $experimental_registry,
      $saved_value_registry,
    );
  }

}
