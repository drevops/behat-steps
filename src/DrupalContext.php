<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps;

use DrevOps\BehatSteps\Extension\Context\UserAwareInterface;
use DrevOps\BehatSteps\Steps\Drupal\BatchTrait;
use DrevOps\BehatSteps\Steps\Drupal\BigPipeTrait;
use DrevOps\BehatSteps\Steps\Drupal\BlockTrait;
use DrevOps\BehatSteps\Steps\Drupal\CacheTrait;
use DrevOps\BehatSteps\Steps\Drupal\ConfigOverrideTrait;
use DrevOps\BehatSteps\Steps\Drupal\ConfigTrait;
use DrevOps\BehatSteps\Steps\Drupal\ContentBlockTrait;
use DrevOps\BehatSteps\Steps\Drupal\ContentTrait;
use DrevOps\BehatSteps\Steps\Drupal\DraggableviewsTrait;
use DrevOps\BehatSteps\Steps\Drupal\DrushTrait;
use DrevOps\BehatSteps\Steps\Drupal\EckTrait;
use DrevOps\BehatSteps\Steps\Drupal\EmailTrait;
use DrevOps\BehatSteps\Steps\Drupal\EntityTrait;
use DrevOps\BehatSteps\Steps\Drupal\FileTrait;
use DrevOps\BehatSteps\Steps\Drupal\LanguageTrait;
use DrevOps\BehatSteps\Steps\Drupal\MediaLibraryTrait;
use DrevOps\BehatSteps\Steps\Drupal\MediaTrait;
use DrevOps\BehatSteps\Steps\Drupal\MenuTrait;
use DrevOps\BehatSteps\Steps\Drupal\ModuleTrait;
use DrevOps\BehatSteps\Steps\Drupal\ParagraphsTrait;
use DrevOps\BehatSteps\Steps\Drupal\QueueTrait;
use DrevOps\BehatSteps\Steps\Drupal\RedirectTrait;
use DrevOps\BehatSteps\Steps\Drupal\SearchApiTrait;
use DrevOps\BehatSteps\Steps\Drupal\StateTrait;
use DrevOps\BehatSteps\Steps\Drupal\TaxonomyTrait;
use DrevOps\BehatSteps\Steps\Drupal\TestmodeTrait;
use DrevOps\BehatSteps\Steps\Drupal\TimeTrait;
use DrevOps\BehatSteps\Steps\Drupal\UserTrait;
use DrevOps\BehatSteps\Steps\Drupal\WatchdogTrait;
use DrevOps\BehatSteps\Steps\Drupal\WebformTrait;

/**
 * Zero-config context carrying the whole vocabulary a Drupal suite needs.
 *
 * Extending this class is enough to write features against a Drupal site
 * without declaring a step. It is 'WebContext' plus every trait under
 * 'Steps\Drupal', so a Drupal project extends 1 class and gets all 64 step
 * traits.
 *
 * Each of those traits composes the helpers it needs, so the traits that
 * create entities also compose the entity teardown.
 *
 * A trait for a contrib module resolves nothing until one of its steps runs.
 * That step fails with a message naming the module only when the module is
 * not enabled.
 *
 * Composing all of them therefore costs a project nothing.
 *
 * Registering this context beside 'WebContext' is fatal, because the 34 web
 * traits would register their steps twice. 'WebContext::assertOneContext()'
 * reports that rather than letting Behat name an arbitrary step.
 *
 * @see \DrevOps\BehatSteps\WebContext
 * @see \DrevOps\BehatSteps\Steps\Helper\Drupal\EntityLifecycleTrait
 */
class DrupalContext extends WebContext implements UserAwareInterface {

  use BatchTrait;
  use BigPipeTrait;
  use BlockTrait;
  use CacheTrait;
  use ConfigOverrideTrait;
  use ConfigTrait;
  use ContentBlockTrait;
  use ContentTrait;
  use DraggableviewsTrait;
  use DrushTrait;
  use EckTrait;
  use EmailTrait;
  use EntityTrait;
  use FileTrait;
  use LanguageTrait;
  use MediaLibraryTrait;
  use MediaTrait;
  use MenuTrait;
  use ModuleTrait;
  use ParagraphsTrait;
  use QueueTrait;
  use RedirectTrait;
  use SearchApiTrait;
  use StateTrait;
  use TaxonomyTrait;
  use TestmodeTrait;
  use TimeTrait;
  use UserTrait;
  use WatchdogTrait;
  use WebformTrait;

}
