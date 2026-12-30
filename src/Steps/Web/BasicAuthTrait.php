<?php

declare(strict_types=1);

namespace DrevOps\BehatSteps\Steps\Web;

use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Behat\Hook\Scope\BeforeStepScope;
use Behat\Hook\BeforeScenario;
use Behat\Hook\BeforeStep;
use DrevOps\BehatSteps\Extension\Config\Option;

/**
 * Keep HTTP basic authentication applied across session resets.
 *
 * - Re-apply the configured credentials before every scenario and step.
 *
 * Mink resets the session before every scenario and on every fast logout,
 * which clears request headers and drops the credentials. Without the
 * re-application, a site behind webserver-level basic auth answers 401
 * mid-scenario.
 *
 * The hooks are a no-op when no credentials are configured.
 *
 * BrowserKit and Chrome send the credentials to every host a scenario visits,
 * unless the `credential_hosts` extension option limits them. Selenium2 sends
 * only the credentials in `base_url`, and only to that site.
 *
 * Skip with tag: `@behat-steps-skip:BasicAuthTrait`.
 *
 * @title Basic authentication
 *
 * @phpstan-require-extends \DrevOps\BehatSteps\WebRawContext
 */
trait BasicAuthTrait {

  /**
   * Whether the scenario opted out of re-applying the credentials.
   */
  protected bool $basicAuthSkip = FALSE;

  /**
   * Apply basic auth after Mink has reset the session for the scenario.
   */
  #[BeforeScenario]
  public function basicAuthBeforeScenario(BeforeScenarioScope $scope): void {
    $this->basicAuthSkip = $this->skipTag(__TRAIT__, $scope);

    if ($this->basicAuthSkip) {
      return;
    }

    $this->basicAuthApply();
  }

  /**
   * Re-apply basic auth in case a step reset the session.
   */
  #[BeforeStep]
  public function basicAuthBeforeStep(BeforeStepScope $scope): void {
    if ($this->basicAuthSkip) {
      return;
    }

    $this->basicAuthApply();
  }

  /**
   * Apply the resolved credentials to the session.
   */
  public function basicAuthApply(): void {
    $this->getBasicAuthenticator()->applyBasicAuth();
  }

  /**
   * Declares the options this trait reads.
   *
   * @return array<int, \DrevOps\BehatSteps\Extension\Config\Option>
   *   The options this trait declares.
   */
  protected function basicAuthConfigSchema(): array {
    return [
      new Option('enabled', default: TRUE, description: "If `TRUE`, applies the user name and password in Mink's `base_url`, as in `https://user:pass@example.com`, to the browser session before each scenario and each step. If `FALSE`, those hooks don't apply them, though a `browserkit_http` session, a logout and the HTTP clients still send them to the site."),
    ];
  }

}
