<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Exception\ExpectationException;
use Behat\Step\Then;
use DrevOps\BehatSteps\Steps\Helper\Web\PageFetchTrait;

/**
 * Check which pages the visitor has access to.
 *
 * - Assert that the visitor has access to every page in a table.
 * - Assert that the visitor has no access to any page in a table.
 *
 * Each page is requested with the visitor's cookies, so a step checks access
 * as the user logged in, or as an anonymous visitor. The page in the browser
 * stays where it was, and the steps work with every browser driver.
 *
 * A status code from 200 to 299 means access, and only 403 means no access. A
 * redirect is not followed, so a page that redirects fails both steps, such as
 * one that sends an anonymous visitor to a login page.
 *
 * @title Page access
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait AccessTrait {

  use PageFetchTrait;

  /**
   * Assert that the visitor has access to every page in a table.
   *
   * Every page is requested before the step fails, and the failure lists each
   * page that did not respond with a status code from 200 to 299.
   *
   * @code
   * Then I should have access to the following pages:
   *   | /node/add/article |
   *   | /admin/content    |
   * @endcode
   *
   * @actor:person
   */
  #[Then('I should have access to the following pages:')]
  public function accessAssertPagesAllowed(TableNode $pages): void {
    $paths = $pages->getColumn(0);
    $failures = $this->pageFetchGetStatusFailures($paths, 200, 299);

    if ($failures !== []) {
      throw new ExpectationException(sprintf('%d of %d pages are not accessible, but they should be:', count($failures), count($paths)) . PHP_EOL . '  ' . implode(PHP_EOL . '  ', $failures), $this->getSession()->getDriver());
    }
  }

  /**
   * Assert that the visitor has no access to any page in a table.
   *
   * Every page is requested before the step fails, and the failure lists each
   * page that did not respond with the status code 403. A page that does not
   * exist or fails to load is listed too.
   *
   * @code
   * Then I should not have access to the following pages:
   *   | /admin/people |
   *   | /admin/config |
   * @endcode
   *
   * @actor:person
   */
  #[Then('I should not have access to the following pages:')]
  public function accessAssertPagesNotAllowed(TableNode $pages): void {
    $paths = $pages->getColumn(0);
    $failures = $this->pageFetchGetStatusFailures($paths, 403, 403);

    if ($failures !== []) {
      throw new ExpectationException(sprintf('%d of %d pages do not deny access with the status code 403, but they should:', count($failures), count($paths)) . PHP_EOL . '  ' . implode(PHP_EOL . '  ', $failures), $this->getSession()->getDriver());
    }
  }

}
