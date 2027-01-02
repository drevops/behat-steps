<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Tests\Unit\Backend\Drupal;

use DrevOps\BehatSteps\Backend\BackendInterface;
use DrevOps\BehatSteps\Backend\Capability\AccessCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\AuthenticationCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\CacheCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\ContentCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\CronCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\EntityLookupCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\LanguageCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\MailCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\RequestEnvironmentCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\RoleCapabilityInterface;
use DrevOps\BehatSteps\Backend\Capability\UserCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\BatchCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\BlockCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ConfigCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ConfigEntityCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\CoreCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\EntityDefinitionCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\MenuLinkCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\ModuleCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\NodeCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\PathAliasCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\RedirectCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\StateCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\TermCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\Capability\UserActivityCapabilityInterface;
use DrevOps\BehatSteps\Backend\Drupal\DrupalBackend;
use DrevOps\BehatSteps\Backend\Drupal\DrupalBackendInterface;
use DrevOps\BehatSteps\Backend\Exception\BootstrapException;
use DrevOps\BehatSteps\Tests\Unit\Backend\Fixtures\FakeVersionDrupalBackend;
use DrevOps\BehatSteps\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests DrupalBackend's capability surface and 'detectMajorVersion()'.
 *
 * Behavior past construction requires a real Drupal bootstrap and is
 * exercised by the Kernel test suite.
 */
#[CoversClass(DrupalBackend::class)]
#[Group('backends')]
#[Group('drupal')]
class DrupalBackendTest extends UnitTestCase {

  /**
   * A directory carrying both entry files 'detectMajorVersion()' requires.
   */
  protected const DRUPAL_ROOT = __DIR__ . '/../../../../fixtures/backend/drupal-root';

  protected function tearDown(): void {
    FakeVersionDrupalBackend::$nextVersion = '11.5.0';

    parent::tearDown();
  }

  public function testImplementsDrupalBackendInterface(): void {
    $interfaces = (array) class_implements(DrupalBackend::class);

    $this->assertContains(DrupalBackendInterface::class, $interfaces);
    $this->assertContains(BackendInterface::class, $interfaces);
  }

  /**
   * Tests that DrupalBackend advertises every capability its interface covers.
   *
   * @param string $capability_class
   *   The capability interface name.
   */
  #[DataProvider('dataProviderImplementsCapability')]
  public function testImplementsCapability(string $capability_class): void {
    $this->assertTrue(is_subclass_of(DrupalBackend::class, $capability_class), sprintf(
      'DrupalBackend must implement %s.',
      $capability_class
    ));
  }

  public static function dataProviderImplementsCapability(): \Iterator {
    yield 'access' => [AccessCapabilityInterface::class];
    yield 'authentication' => [AuthenticationCapabilityInterface::class];
    yield 'batch' => [BatchCapabilityInterface::class];
    yield 'block' => [BlockCapabilityInterface::class];
    yield 'cache' => [CacheCapabilityInterface::class];
    yield 'config' => [ConfigCapabilityInterface::class];
    yield 'config entity' => [ConfigEntityCapabilityInterface::class];
    yield 'content' => [ContentCapabilityInterface::class];
    yield 'core' => [CoreCapabilityInterface::class];
    yield 'cron' => [CronCapabilityInterface::class];
    yield 'entity definition' => [EntityDefinitionCapabilityInterface::class];
    yield 'entity lookup' => [EntityLookupCapabilityInterface::class];
    yield 'language' => [LanguageCapabilityInterface::class];
    yield 'mail' => [MailCapabilityInterface::class];
    yield 'module' => [ModuleCapabilityInterface::class];
    yield 'menu link' => [MenuLinkCapabilityInterface::class];
    yield 'node' => [NodeCapabilityInterface::class];
    yield 'path alias' => [PathAliasCapabilityInterface::class];
    yield 'redirect' => [RedirectCapabilityInterface::class];
    yield 'request environment' => [RequestEnvironmentCapabilityInterface::class];
    yield 'role' => [RoleCapabilityInterface::class];
    yield 'state' => [StateCapabilityInterface::class];
    yield 'term' => [TermCapabilityInterface::class];
    yield 'user activity' => [UserActivityCapabilityInterface::class];
    yield 'user' => [UserCapabilityInterface::class];
  }

  public function testDetectMajorVersionRejectsNonNumeric(): void {
    $this->expectException(BootstrapException::class);
    $this->expectExceptionMessageMatches('/Unable to extract major Drupal core version/');

    FakeVersionDrupalBackend::$nextVersion = 'zz.x';
    new FakeVersionDrupalBackend(static::DRUPAL_ROOT, 'default');
  }

  /**
   * Tests that a Drupal version below the lowest supported one is rejected.
   *
   * @param string $version
   *   The Drupal version the backend detects.
   */
  #[DataProvider('dataProviderDetectMajorVersionRejectsUnsupported')]
  public function testDetectMajorVersionRejectsUnsupported(string $version): void {
    $this->expectException(BootstrapException::class);
    $this->expectExceptionMessage(sprintf('Unsupported Drupal core version %s. Drupal 11.5 or higher is required.', $version));

    FakeVersionDrupalBackend::$nextVersion = $version;
    new FakeVersionDrupalBackend(static::DRUPAL_ROOT, 'default');
  }

  public static function dataProviderDetectMajorVersionRejectsUnsupported(): \Iterator {
    yield 'older major' => ['10.6.0'];
    yield 'older minor' => ['11.4.12'];
    yield 'development version of an older minor' => ['11.4-dev'];
  }

  /**
   * Tests that the lowest supported Drupal version and newer are accepted.
   *
   * @param string $version
   *   The Drupal version the backend detects.
   * @param int $expected
   *   The major version the backend is expected to report.
   */
  #[DataProvider('dataProviderDetectMajorVersionAcceptsSupported')]
  public function testDetectMajorVersionAcceptsSupported(string $version, int $expected): void {
    FakeVersionDrupalBackend::$nextVersion = $version;
    $backend = new FakeVersionDrupalBackend(static::DRUPAL_ROOT, 'default');

    $this->assertSame($expected, $backend->getDrupalVersion());
  }

  public static function dataProviderDetectMajorVersionAcceptsSupported(): \Iterator {
    yield 'development version of the lowest minor' => ['11.5-dev', 11];
    yield 'pre-release of the lowest minor' => ['11.5.0-alpha1', 11];
    yield 'lowest minor' => ['11.5.0', 11];
    yield '2-digit minor' => ['11.10.0', 11];
    yield 'newer major' => ['12.0.1', 12];
    yield 'development version of a newer major' => ['12.0-dev', 12];
  }

  public function testDetectMajorVersionRejectsRootWithoutDrupal(): void {
    $this->expectException(BootstrapException::class);
    $this->expectExceptionMessageMatches('/No Drupal installation found at/');

    new FakeVersionDrupalBackend(__DIR__, 'default');
  }

  /**
   * Tests that a root missing either entry file is rejected.
   *
   * @param string $present
   *   The entry file the root carries, relative to it.
   * @param string $missing
   *   The entry file the root lacks, named in the expected message.
   */
  #[DataProvider('dataProviderDetectMajorVersionRejectsPartialRoot')]
  public function testDetectMajorVersionRejectsPartialRoot(string $present, string $missing): void {
    $this->writeFixture('partial-root' . $present, '');

    $this->expectException(BootstrapException::class);
    $this->expectExceptionMessage($missing . ' is missing');

    new FakeVersionDrupalBackend(static::$tmp . '/partial-root', 'default');
  }

  public static function dataProviderDetectMajorVersionRejectsPartialRoot(): \Iterator {
    yield 'bootstrap include missing' => ['/autoload.php', '/core/includes/bootstrap.inc'];
    yield 'autoloader missing' => ['/core/includes/bootstrap.inc', '/autoload.php'];
  }

}
