<?php

/**
 * @file
 * Rector configuration.
 *
 * @see https://getrector.com/documentation
 * @see https://getrector.com/documentation/set-lists
 */

declare(strict_types=1);

use Rector\CodeQuality\Rector\ClassMethod\InlineArrayReturnAssignRector;
use Rector\CodeQuality\Rector\Empty_\SimplifyEmptyCheckOnEmptyArrayRector;
use Rector\CodingStyle\Rector\Catch_\CatchExceptionNameMatchingTypeRector;
use Rector\CodingStyle\Rector\ClassMethod\NewlineBeforeNewAssignSetRector;
use Rector\CodingStyle\Rector\Stmt\NewlineAfterStatementRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\If_\RemoveAlwaysTrueIfConditionRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;
use Rector\Privatization\Rector\ClassConst\PrivatizeFinalClassConstantRector;
use Rector\Privatization\Rector\ClassMethod\PrivatizeFinalClassMethodRector;
use Rector\Privatization\Rector\Property\PrivatizeFinalClassPropertyRector;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;

return RectorConfig::configure()
  ->withPaths([
    __DIR__ . '/docs.php',
    __DIR__ . '/scripts',
    __DIR__ . '/src',
    __DIR__ . '/tests/behat/bootstrap',
    __DIR__ . '/tests/behat/fixtures_drupal/d11/web/modules/custom',
    __DIR__ . '/tests/behat/fixtures_drupal/d12/web/modules/custom',
    __DIR__ . '/tests/phpunit/src',
  ])
  ->withSkip([
    CatchExceptionNameMatchingTypeRector::class,
    ChangeSwitchToMatchRector::class,
    InlineArrayReturnAssignRector::class,
    NewlineAfterStatementRector::class,
    NewlineBeforeNewAssignSetRector::class,
    // The project uses protected throughout, including on final classes.
    PrivatizeFinalClassConstantRector::class,
    PrivatizeFinalClassMethodRector::class,
    PrivatizeFinalClassPropertyRector::class,
    RemoveAlwaysTrueIfConditionRector::class,
    SimplifyEmptyCheckOnEmptyArrayRector::class,
    '*/vendor/*',
    '*/node_modules/*',
    __DIR__ . '/tests/behat/bootstrap/BehatCliContext.php',
  ])
  ->withPhpSets(php83: TRUE)
  ->withAttributesSets(behat: TRUE)
  ->withPreparedSets(
    codeQuality: TRUE,
    codingStyle: TRUE,
    deadCode: TRUE,
    naming: TRUE,
    privatization: TRUE,
    typeDeclarations: TRUE,
  )
  ->withRules([
    SafeDeclareStrictTypesRector::class,
  ])
  // The fixture site owns the Drupal classes the analysed code references, so
  // its autoloader has to be loaded rather than only scanned. Resolving a
  // parent class such as 'KernelTestBase' needs the class, not its file.
  ->withBootstrapFiles([
    __DIR__ . '/build/web/autoload.php',
  ])
  // Contrib classes are registered by Drupal at runtime rather than by
  // Composer, so the extension directories are scanned as well.
  ->withAutoloadPaths([
    __DIR__ . '/build/web/core',
    __DIR__ . '/build/web/modules',
    __DIR__ . '/build/web/themes',
    __DIR__ . '/build/web/profiles',
  ])
  ->withFileExtensions([
    'php',
    'module',
    'install',
    'profile',
    'theme',
    'inc',
    'engine',
  ])
  ->withImportNames(importNames: FALSE, importDocBlockNames: FALSE);
